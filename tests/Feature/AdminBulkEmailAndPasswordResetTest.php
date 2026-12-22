<?php

namespace Tests\Feature;

use App\Mail\BulkMessageMail;
use App\Mail\NewPasswordMail;
use App\Models\User;
use App\Services\MailSettingsService;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminBulkEmailAndPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsAndRewardsSeeder::class);

        $this->admin = $this->makeUser('DGW2026000001', 'admin', 'Active', 'admin@example.com');
    }

    private function makeUser(string $id, string $role = 'member', string $status = 'Active', ?string $email = null): User
    {
        return User::query()->create([
            'user_id' => $id,
            'user_name' => 'Name ' . $id,
            'email' => $email ?? strtolower($id) . '@example.com',
            'contact' => '9999999999',
            'password' => Hash::make('OldPass@123'),
            'role' => $role,
            'sponsor_id' => null,
            'status' => $status,
            'registration_date' => now(),
        ]);
    }

    private function configureSmtp(string $host = 'smtp.example.com', int $port = 465): void
    {
        app(MailSettingsService::class)->save([
            'host' => $host, 'port' => $port, 'encryption' => 'ssl',
            'username' => 'noreply@example.com', 'password' => 'secret',
            'from_address' => 'noreply@example.com', 'from_name' => 'DigiGrow',
        ]);
    }

    /** Runs the chunk endpoint until done, like the browser does. */
    private function runAll(string $route, array $payload): array
    {
        $after = 0; $sent = 0; $failed = []; $calls = 0;
        do {
            $res = $this->actingAs($this->admin)->postJson(route($route), $payload + ['after_id' => $after])->assertOk()->json();
            $sent += $res['sent']; $failed = array_merge($failed, $res['failed']);
            $after = $res['next_after_id']; $calls++;
        } while (! $res['done'] && $calls < 50);

        return compact('sent', 'failed', 'calls');
    }

    public function test_pages_render_for_admin_and_are_forbidden_for_members(): void
    {
        $member = $this->makeUser('DGW2026000002');

        $this->actingAs($this->admin)->get(route('admin.settings'))->assertOk()->assertSee('Send New Password to All Users');
        $this->actingAs($this->admin)->get(route('admin.bulk-email'))->assertOk()->assertSee('Send Email to Members');

        // EnsureAdmin redirects members away; nothing may be processed or sent.
        Mail::fake();
        $this->configureSmtp();
        $this->actingAs($member)->get(route('admin.settings'))->assertRedirect();
        $this->actingAs($member)->postJson(route('admin.settings.password-reset'), ['audience' => 'all', 'after_id' => 0, 'confirm' => 'RESET'])->assertRedirect();
        $this->actingAs($member)->postJson(route('admin.bulk-email.send'), ['audience' => 'all', 'subject' => 'x', 'body' => 'y', 'after_id' => 0])->assertRedirect();
        Mail::assertNothingSent();
        $this->assertTrue(Hash::check('OldPass@123', $member->fresh()->password));
    }

    public function test_smtp_password_is_stored_encrypted_and_kept_when_left_blank(): void
    {
        $this->configureSmtp();
        $this->assertNotSame('secret', \App\Models\Setting::getValue('mail_password'));

        $this->actingAs($this->admin)->post(route('admin.settings.mail'), [
            'host' => 'smtp.hostinger.com', 'port' => 465, 'encryption' => 'ssl',
            'username' => 'noreply@example.com', 'password' => '',
            'from_address' => 'noreply@example.com', 'from_name' => 'DigiGrow',
        ])->assertRedirect();

        $this->assertSame('secret', app(MailSettingsService::class)->get()['password']);
        $this->assertSame('smtp.hostinger.com', app(MailSettingsService::class)->get()['host']);
    }

    public function test_password_reset_is_refused_without_smtp_and_changes_nothing(): void
    {
        Mail::fake();
        $member = $this->makeUser('DGW2026000002');

        $this->actingAs($this->admin)
            ->postJson(route('admin.settings.password-reset'), ['audience' => 'all', 'after_id' => 0, 'confirm' => 'RESET'])
            ->assertStatus(422);

        $this->assertTrue(Hash::check('OldPass@123', $member->fresh()->password));
        Mail::assertNothingSent();
    }

    public function test_password_reset_requires_typed_confirmation(): void
    {
        $this->configureSmtp();
        $this->actingAs($this->admin)
            ->postJson(route('admin.settings.password-reset'), ['audience' => 'all', 'after_id' => 0, 'confirm' => 'yes'])
            ->assertStatus(422);
    }

    public function test_password_reset_emails_each_member_in_batches_and_new_password_logs_in(): void
    {
        Mail::fake();
        $this->configureSmtp();
        for ($i = 2; $i <= 24; $i++) {
            $this->makeUser(sprintf('DGW2026%06d', $i), 'member', $i % 2 ? 'Pending' : 'Active');
        }

        $result = $this->runAll('admin.settings.password-reset', ['audience' => 'all', 'confirm' => 'RESET']);

        $this->assertSame(23, $result['sent']);
        $this->assertSame([], $result['failed']);
        $this->assertSame(3, $result['calls']); // 10 + 10 + 3
        Mail::assertSent(NewPasswordMail::class, 23);

        // Admin untouched.
        $this->assertTrue(Hash::check('OldPass@123', $this->admin->fresh()->password));
        Mail::assertNotSent(NewPasswordMail::class, fn ($m) => $m->user->is($this->admin));

        // Every member got a different password, and the emailed one is the one saved.
        $passwords = [];
        Mail::assertSent(NewPasswordMail::class, function (NewPasswordMail $m) use (&$passwords) {
            $passwords[] = $m->password;
            $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)[A-Za-z\d]{10}$/', $m->password);
            $this->assertTrue(Hash::check($m->password, $m->user->fresh()->password));
            $this->assertTrue($m->hasTo($m->user->email));

            return true;
        });
        $this->assertCount(23, array_unique($passwords));

        // And it actually works on the login form, with the email rendered.
        $mail = null;
        Mail::assertSent(NewPasswordMail::class, function ($m) use (&$mail) { $mail ??= $m; return true; });
        $html = $mail->render();
        $this->assertStringContainsString($mail->password, $html);
        $this->assertStringContainsString($mail->user->user_id, $html);

        auth()->logout();
        $this->post(route('login.post'), ['login' => $mail->user->user_id, 'password' => $mail->password])
            ->assertRedirect();
        $this->assertAuthenticatedAs($mail->user->fresh());
    }

    public function test_password_reset_audience_filter(): void
    {
        Mail::fake();
        $this->configureSmtp();
        $active = $this->makeUser('DGW2026000002', 'member', 'Active');
        $pending = $this->makeUser('DGW2026000003', 'member', 'Pending');

        $result = $this->runAll('admin.settings.password-reset', ['audience' => 'Pending', 'confirm' => 'RESET']);

        $this->assertSame(1, $result['sent']);
        $this->assertTrue(Hash::check('OldPass@123', $active->fresh()->password));
        $this->assertFalse(Hash::check('OldPass@123', $pending->fresh()->password));
    }

    public function test_failed_email_leaves_password_unchanged(): void
    {
        // Real SMTP transport pointed at a closed local port: every send fails.
        $this->configureSmtp('127.0.0.1', 1);
        $member = $this->makeUser('DGW2026000002');

        $result = $this->runAll('admin.settings.password-reset', ['audience' => 'all', 'confirm' => 'RESET']);

        $this->assertSame(0, $result['sent']);
        $this->assertCount(1, $result['failed']);
        $this->assertSame('DGW2026000002', $result['failed'][0]['user_id']);
        $this->assertTrue(Hash::check('OldPass@123', $member->fresh()->password));
    }

    public function test_bulk_email_is_personalised_and_sent_to_every_member_once(): void
    {
        Mail::fake();
        $this->configureSmtp();
        for ($i = 2; $i <= 13; $i++) {
            $this->makeUser(sprintf('DGW2026%06d', $i));
        }

        $result = $this->runAll('admin.bulk-email.send', [
            'audience' => 'all', 'subject' => 'Hi {name}', 'body' => "Your ID is {user_id}\n<b>not html</b>",
        ]);

        $this->assertSame(12, $result['sent']);
        Mail::assertSent(BulkMessageMail::class, 12);
        Mail::assertNotSent(BulkMessageMail::class, fn ($m) => $m->hasTo('admin@example.com'));
        Mail::assertSent(BulkMessageMail::class, function (BulkMessageMail $m) {
            $this->assertTrue($m->hasTo('dgw2026000005@example.com') ? $m->heading === 'Hi Name DGW2026000005' : true);
            $html = $m->render();
            $this->assertStringContainsString('&lt;b&gt;not html&lt;/b&gt;', $html); // escaped
            $this->assertStringNotContainsString('{user_id}', $html);

            return true;
        });
    }

    public function test_bulk_email_preview_goes_only_to_the_admin(): void
    {
        Mail::fake();
        $this->configureSmtp();
        $this->makeUser('DGW2026000002');

        $res = $this->actingAs($this->admin)->postJson(route('admin.bulk-email.send'), [
            'audience' => 'all', 'subject' => 'Test', 'body' => 'Hello', 'after_id' => 0, 'preview' => true,
        ])->assertOk()->json();

        $this->assertTrue($res['done']);
        Mail::assertSent(BulkMessageMail::class, 1);
        Mail::assertSent(BulkMessageMail::class, fn ($m) => $m->hasTo('admin@example.com'));
    }
}
