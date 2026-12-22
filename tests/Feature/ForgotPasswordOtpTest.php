<?php

namespace Tests\Feature;

use App\Mail\PasswordOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ForgotPasswordOtpTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->member = User::query()->create([
            'user_id' => 'DGW1234567890', 'user_name' => 'Meera Joshi', 'email' => 'meera@example.com', 'contact' => '9999999999',
            'password' => Hash::make('old-pass1'), 'role' => 'member', 'status' => 'Active',
        ]);
    }

    private function requestOtp(string $login = 'meera@example.com'): string
    {
        $otp = null;
        $this->post(route('password.email'), ['login' => $login])->assertRedirect(route('password.otp'));
        Mail::assertSent(PasswordOtpMail::class, function (PasswordOtpMail $m) use (&$otp) {
            $otp = $m->otp;

            return $m->hasTo('meera@example.com');
        });

        return $otp;
    }

    public function test_login_page_links_to_otp_forgot_password_page(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false)->assertSee('Forgot password?');
        $this->get(route('password.request'))->assertOk()->assertSee('Send OTP')->assertSee('Email or DigiGrow User ID');
    }

    public function test_full_reset_with_email_otp(): void
    {
        $otp = $this->requestOtp();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

        $mail = new PasswordOtpMail($this->member, $otp, 10, 'DigiGrow');
        $mail->assertSeeInHtml($otp)->assertSeeInHtml('DGW1234567890')->assertSeeInHtml('10 minutes');

        // Stored hashed, not as plain text.
        $row = DB::table('password_reset_tokens')->where('email', 'meera@example.com')->first();
        $this->assertNotSame($otp, $row->token);

        $this->get(route('password.otp'))->assertOk()->assertSee('me***@example.com')->assertSee('Resend code');

        $this->post(route('password.otp.verify'), ['otp' => $otp, 'password' => 'NewPass@9', 'password_confirmation' => 'NewPass@9'])
            ->assertRedirect(route('login'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPass@9', $this->member->fresh()->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        // Same code cannot be used twice; new password signs in.
        $this->post(route('password.otp.verify'), ['otp' => $otp, 'password' => 'Other@99', 'password_confirmation' => 'Other@99'])
            ->assertRedirect(route('password.request'));
        $this->post(route('login.post'), ['login' => 'DGW1234567890', 'password' => 'NewPass@9'])->assertRedirect(route('user.dashboard'));
    }

    public function test_user_id_works_and_unknown_or_suspended_accounts_are_refused(): void
    {
        $this->requestOtp('dgw1234567890');

        $this->post(route('password.email'), ['login' => 'nobody@example.com'])->assertSessionHasErrors('login');
        $this->member->update(['status' => 'Suspended']);
        DB::table('password_reset_tokens')->delete();
        $this->post(route('password.email'), ['login' => 'meera@example.com'])->assertSessionHasErrors('login');
    }

    public function test_wrong_codes_are_limited_and_expired_codes_fail(): void
    {
        $otp = $this->requestOtp();
        $wrong = $otp === '000000' ? '111111' : '000000';
        $form = fn ($code) => ['otp' => $code, 'password' => 'NewPass@9', 'password_confirmation' => 'NewPass@9'];

        $this->post(route('password.otp.verify'), $form($wrong))->assertSessionHasErrors(['otp' => 'Wrong code. 4 tries left.']);
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('password.otp.verify'), $form($wrong));
        }
        $this->post(route('password.otp.verify'), $form($wrong))->assertSessionHas('error', fn ($e) => str_contains($e, 'Too many wrong codes'));
        // Even the right code no longer works after too many tries.
        $this->post(route('password.otp.verify'), $form($otp))->assertSessionHas('error', fn ($e) => str_contains($e, 'expired'));
        $this->assertTrue(Hash::check('old-pass1', $this->member->fresh()->password));

        // A code older than 10 minutes is rejected.
        $this->travel(2)->minutes();
        $otp = $this->requestOtp();
        $this->travel(11)->minutes();
        $this->post(route('password.otp.verify'), $form($otp))->assertSessionHas('error', fn ($e) => str_contains($e, 'expired'));
        $this->assertTrue(Hash::check('old-pass1', $this->member->fresh()->password));
    }

    public function test_resend_waits_a_minute_and_mismatched_passwords_fail(): void
    {
        $otp = $this->requestOtp();
        $this->post(route('password.email'), ['login' => 'meera@example.com'])
            ->assertRedirect(route('password.otp'))->assertSessionHas('error', fn ($e) => str_contains($e, 'seconds'));
        Mail::assertSentCount(1);

        $this->post(route('password.otp.verify'), ['otp' => $otp, 'password' => 'NewPass@9', 'password_confirmation' => 'Different1'])
            ->assertSessionHasErrors('password');

        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['login' => 'meera@example.com'])->assertSessionHas('success');
        Mail::assertSentCount(2);
    }

    public function test_verify_page_needs_a_requested_code_and_logged_in_users_are_sent_away(): void
    {
        $this->get(route('password.otp'))->assertRedirect(route('password.request'));
        $this->actingAs($this->member)->get(route('password.request'))->assertRedirect();
    }
}
