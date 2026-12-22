<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BulkMessageMail;
use App\Mail\NewPasswordMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\MailSettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Admin → Settings (SMTP + bulk password reset) and Admin → Bulk Email.
 *
 * Bulk actions are processed in small batches: the browser calls the *Chunk
 * endpoints repeatedly with an "after_id" cursor until done, so a run of any
 * size never hits a PHP/server timeout and needs no queue worker.
 */
class CommunicationController extends Controller
{
    private const BATCH_SIZE = 10;

    public const AUDIENCES = [
        'all' => 'All members',
        'Active' => 'Active members only',
        'Pending' => 'Pending members only',
    ];

    public function __construct(private MailSettingsService $mail)
    {
    }

    // ---------------------------------------------------------------- Settings

    public function settings(): View
    {
        return view('admin.settings', [
            'mail' => $this->mail->get(),
            'mailReady' => $this->mail->isConfigured(),
            'audiences' => $this->audienceCounts(),
            'lastReset' => json_decode((string) Setting::getValue('last_password_reset_run', ''), true),
        ]);
    }

    public function updateMailSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'host' => ['required', 'string', 'max:190'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', 'in:ssl,tls'],
            'username' => ['required', 'string', 'max:190'],
            'password' => ['nullable', 'string', 'max:190'],
            'from_address' => ['required', 'email', 'max:190'],
            'from_name' => ['required', 'string', 'max:120'],
        ]);

        $this->mail->save($data);

        return back()->with('success', 'Email (SMTP) settings saved. Send a test email to confirm they work.');
    }

    public function testMail(Request $request): RedirectResponse
    {
        $data = $request->validate(['test_to' => ['required', 'email']]);

        if (! $this->mail->isConfigured()) {
            return back()->with('error', 'Save the SMTP settings first.');
        }

        $this->mail->apply();

        try {
            Mail::to($data['test_to'])->send(new BulkMessageMail(
                $this->company() . ' — test email',
                "This is a test email from the admin panel.\nIf you can read this, email sending works.",
                $this->company(),
            ));
        } catch (\Throwable $e) {
            return back()->with('error', 'Test email failed: ' . $this->cleanError($e));
        }

        return back()->with('success', "Test email sent to {$data['test_to']}. Check the inbox (and spam folder).");
    }

    /** One batch of "generate a new password and email it". */
    public function passwordResetChunk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'in:' . implode(',', array_keys(self::AUDIENCES))],
            'after_id' => ['required', 'integer', 'min:0'],
            'confirm' => ['required', 'in:RESET'],
        ]);

        if (! $this->mail->isConfigured()) {
            return response()->json(['message' => 'Email (SMTP) is not set up. No passwords were changed.'], 422);
        }
        $this->mail->apply();

        $users = $this->audienceQuery($data['audience'])
            ->where('id', '>', $data['after_id'])
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();

        $sent = 0;
        $failed = [];

        foreach ($users as $user) {
            $password = $this->generatePassword();

            try {
                Mail::to($user->email, $user->user_name)->send(new NewPasswordMail($user, $password, $this->company()));

                // Only change the password once the email has gone out,
                // so nobody is locked out by a failed delivery.
                $user->forceFill(['password' => Hash::make($password)])->save();
                $sent++;
            } catch (\Throwable $e) {
                Log::warning('Bulk password reset email failed', ['user_id' => $user->user_id, 'error' => $e->getMessage()]);
                $failed[] = ['user_id' => $user->user_id, 'email' => $user->email, 'error' => $this->cleanError($e)];
            }
        }

        $done = $users->count() < self::BATCH_SIZE;

        return response()->json([
            'sent' => $sent,
            'failed' => $failed,
            'next_after_id' => (int) ($users->last()->id ?? $data['after_id']),
            'done' => $done,
        ]);
    }

    /** Called by the page when a reset run ends, to keep a record of it. */
    public function passwordResetFinished(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'string'],
            'sent' => ['required', 'integer', 'min:0'],
            'failed' => ['required', 'integer', 'min:0'],
        ]);

        Setting::setValue('last_password_reset_run', json_encode([
            'at' => now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST',
            'by' => $request->user()->user_id,
            'audience' => self::AUDIENCES[$data['audience']] ?? $data['audience'],
            'sent' => $data['sent'],
            'failed' => $data['failed'],
        ]));

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------- Bulk email

    public function bulkEmail(): View
    {
        return view('admin.bulk-email', [
            'mailReady' => $this->mail->isConfigured(),
            'audiences' => $this->audienceCounts(),
        ]);
    }

    /** One batch of the bulk email, or a single preview to the admin. */
    public function bulkEmailChunk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'in:' . implode(',', array_keys(self::AUDIENCES))],
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:20000'],
            'after_id' => ['required', 'integer', 'min:0'],
            'preview' => ['nullable', 'boolean'],
        ]);

        if (! $this->mail->isConfigured()) {
            return response()->json(['message' => 'Email (SMTP) is not set up. Go to Admin → Settings first.'], 422);
        }
        $this->mail->apply();

        $users = $request->boolean('preview')
            ? collect([$request->user()])
            : $this->audienceQuery($data['audience'])
                ->where('id', '>', $data['after_id'])
                ->orderBy('id')
                ->limit(self::BATCH_SIZE)
                ->get();

        $sent = 0;
        $failed = [];

        foreach ($users as $user) {
            try {
                $subject = $this->personalise($data['subject'], $user);
                Mail::to($user->email, $user->user_name)->send(new BulkMessageMail(
                    $subject,
                    $this->personalise($data['body'], $user),
                    $this->company(),
                ));
                $sent++;
            } catch (\Throwable $e) {
                Log::warning('Bulk email failed', ['user_id' => $user->user_id, 'error' => $e->getMessage()]);
                $failed[] = ['user_id' => $user->user_id, 'email' => $user->email, 'error' => $this->cleanError($e)];
            }
        }

        return response()->json([
            'sent' => $sent,
            'failed' => $failed,
            'next_after_id' => (int) ($users->last()->id ?? $data['after_id']),
            'done' => $request->boolean('preview') || $users->count() < self::BATCH_SIZE,
        ]);
    }

    // ---------------------------------------------------------------- Helpers

    /** Members with an email address; admin accounts are never included. */
    private function audienceQuery(string $audience): Builder
    {
        return User::query()
            ->where('role', '!=', 'admin')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->when($audience !== 'all', fn ($q) => $q->where('status', $audience));
    }

    private function audienceCounts(): array
    {
        $out = [];
        foreach (self::AUDIENCES as $key => $label) {
            $out[$key] = ['label' => $label, 'count' => $this->audienceQuery($key)->count()];
        }

        return $out;
    }

    private function personalise(string $text, User $user): string
    {
        return strtr($text, [
            '{name}' => (string) $user->user_name,
            '{user_id}' => (string) $user->user_id,
            '{email}' => (string) $user->email,
        ]);
    }

    /** 10 characters, no look-alikes (0/O, 1/l/I), always letters + digits. */
    private function generatePassword(): string
    {
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnpqrstuvwxyz';
        $digits = '23456789';
        $all = $upper . $lower . $digits;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];
        while (count($chars) < 10) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Fisher–Yates with a secure RNG.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    private function company(): string
    {
        return (string) Setting::getValue('company_name', 'DigiGrow');
    }

    private function cleanError(\Throwable $e): string
    {
        return mb_strimwidth(trim(preg_replace('/\s+/', ' ', $e->getMessage())), 0, 220, '…');
    }
}
