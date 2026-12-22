<?php

namespace App\Http\Controllers;

use App\Mail\PasswordOtpMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\MailSettingsService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Forgot password by email OTP: the member enters their email or User ID, gets a 6-digit code
 * by email, then enters the code with a new password. Codes are stored hashed in
 * password_reset_tokens, expire after 10 minutes and allow 5 wrong tries.
 */
class PasswordOtpController extends Controller
{
    public const EXPIRES_MINUTES = 10;
    public const RESEND_SECONDS = 60;
    public const MAX_ATTEMPTS = 5;

    public function __construct(private MailSettingsService $mail)
    {
    }

    public function showRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:160']], [
            'login.required' => 'Enter your registered email or DigiGrow User ID.',
        ]);
        $login = trim($data['login']);

        $user = User::query()
            ->where('email', strtolower($login))
            ->orWhere('user_id', strtoupper($login))
            ->first();
        if (! $user || ! $user->email) {
            return back()->withInput()->withErrors(['login' => 'No account found with that email or User ID.']);
        }
        if ($user->status === 'Suspended') {
            return back()->withInput()->withErrors(['login' => 'This account is suspended. Please contact support.']);
        }

        $email = strtolower($user->email);
        $existing = DB::table('password_reset_tokens')->where('email', $email)->first();
        if ($existing && Carbon::parse($existing->created_at)->gt(now()->subSeconds(self::RESEND_SECONDS))) {
            $wait = self::RESEND_SECONDS - (int) Carbon::parse($existing->created_at)->diffInSeconds(now());
            $request->session()->put('pw_reset_email', $email);

            return redirect()->route('password.otp')->with('error', 'A code was just sent. You can ask for a new one in '.max($wait, 1).' seconds.');
        }

        $this->mail->apply();
        if (! $this->mail->isConfigured() && config('mail.default') === 'log') {
            Log::warning('Password OTP requested but email (SMTP) is not set up in Admin → Settings.', ['user_id' => $user->user_id]);

            return back()->withInput()->with('error', 'Password reset by email is not available right now. Please contact support.');
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($email, $user->user_name)->send(new PasswordOtpMail(
                $user, $otp, self::EXPIRES_MINUTES, (string) Setting::getValue('company_name', 'DigiGrow')
            ));
        } catch (\Throwable $e) {
            Log::error('Password OTP email failed: '.$e->getMessage(), ['user_id' => $user->user_id]);

            return back()->withInput()->with('error', 'We could not send the email. Please try again in a few minutes.');
        }

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($otp), 'created_at' => now()]
        );
        Cache::forget($this->attemptsKey($email));
        $request->session()->put('pw_reset_email', $email);

        return redirect()->route('password.otp')
            ->with('success', 'We sent a 6-digit code to '.$this->mask($email).'. It expires in '.self::EXPIRES_MINUTES.' minutes.');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('pw_reset_email');
        if (! $email) {
            return redirect()->route('password.request');
        }

        return view('auth.reset-password-otp', [
            'maskedEmail' => $this->mask($email),
            'email' => $email,
            'resendSeconds' => self::RESEND_SECONDS,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get('pw_reset_email');
        if (! $email) {
            return redirect()->route('password.request')->with('error', 'Your reset session has ended. Please request a new code.');
        }

        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ], [
            'otp.digits' => 'The code must be the 6 digits from the email.',
        ]);

        $row = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (! $row || Carbon::parse($row->created_at)->lt(now()->subMinutes(self::EXPIRES_MINUTES))) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return back()->with('error', 'This code has expired. Tap "Resend code" to get a new one.');
        }

        $key = $this->attemptsKey($email);
        if (! Hash::check($data['otp'], $row->token)) {
            $attempts = (int) Cache::get($key, 0) + 1;
            Cache::put($key, $attempts, now()->addMinutes(self::EXPIRES_MINUTES));

            if ($attempts >= self::MAX_ATTEMPTS) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                Cache::forget($key);

                return back()->with('error', 'Too many wrong codes. Tap "Resend code" to get a new one.');
            }

            return back()->withErrors(['otp' => 'Wrong code. '.(self::MAX_ATTEMPTS - $attempts).' tries left.']);
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            return redirect()->route('password.request')->with('error', 'Account not found.');
        }

        $user->forceFill(['password' => Hash::make($data['password'])])->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        Cache::forget($key);
        $request->session()->forget('pw_reset_email');

        return redirect()->route('login')
            ->withInput(['login' => $user->user_id])
            ->with('success', 'Password changed. Sign in with your User ID '.$user->user_id.' and the new password.');
    }

    private function attemptsKey(string $email): string
    {
        return 'pw-otp-attempts:'.sha1($email);
    }

    private function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $shown = mb_substr($name, 0, min(2, max(1, mb_strlen($name) - 1)));

        return $shown.str_repeat('*', max(3, mb_strlen($name) - mb_strlen($shown))).'@'.$domain;
    }
}
