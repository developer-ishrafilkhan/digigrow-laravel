<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Services\RegistrationService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('user.dashboard');
        }

        return view('auth.login', [
            'telegramUrl' => Setting::getValue('telegram_url', 'https://t.me/example'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($credentials['login']);
        $user = User::query()
            ->where('user_id', strtoupper($loginInput))
            ->orWhere('email', strtolower($loginInput))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Invalid DigiGrow User ID / Email or password.']);
        }

        if ($user->status === 'Suspended') {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Your account has been suspended. Please contact support.']);
        }

        // Always remembered: a member stays signed in (browser and installed app) until they press Logout.
        Auth::login($user, true);
        $request->session()->regenerate();

        return $user->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('user.dashboard'));
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('user.dashboard');
        }

        // Filled in only from a member's own referral link (?ref=...) with a real ID; otherwise the field is empty.
        $ref = $request->query('ref');
        $sponsor = is_string($ref) ? $this->validSponsor($ref) : null;

        return view('auth.register', [
            'prefillSponsorId' => $sponsor?->user_id,
            'prefillSponsorName' => $sponsor?->user_name,
        ]);
    }

    public function register(Request $request, RegistrationService $registrationService): RedirectResponse
    {
        $data = $request->validate([
            'sponsor_id' => ['required', 'string', 'max:30'],
            'user_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'contact' => ['required', 'string', 'min:7', 'max:25'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'sponsor_id.required' => 'Sponsor ID is required. Please ask the member who invited you for their DigiGrow ID.',
        ]);

        $sponsor = $this->validSponsor($data['sponsor_id']);
        if (! $sponsor) {
            return back()->withInput()->withErrors(['sponsor_id' => 'This Sponsor ID is not valid. Please enter the correct DigiGrow ID of an existing member.']);
        }
        $data['sponsor_id'] = $sponsor->user_id;

        try {
            $user = $registrationService->register($data);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['sponsor_id' => $e->getMessage()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Shown once on the success popup, then gone from the session.
        return redirect()->route('register.success')
            ->with('registration_credentials', [
                'user_id' => $user->user_id,
                'name' => $user->user_name,
                'password' => $data['password'],
            ])
            ->with('success', "Welcome to DigiGrow! Your generated DigiGrow User ID is {$user->user_id}.");
    }

    /** A sponsor must be an existing DigiGrow ID that is not suspended. */
    private function validSponsor(string $code): ?User
    {
        $code = strtoupper(trim($code));

        return $code === '' ? null : User::query()->where('user_id', $code)->where('status', '!=', 'Suspended')->first();
    }

    /** One-time popup with the new member's login details; afterwards it goes straight to the dashboard. */
    public function registerSuccess(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $credentials = $request->session()->get('registration_credentials');
        if (! is_array($credentials) || ($credentials['user_id'] ?? null) !== $request->user()->user_id) {
            return redirect()->route('user.dashboard');
        }

        // Keep the welcome message for the dashboard the popup leads to.
        $request->session()->keep(['success']);

        return response()
            ->view('auth.register-success', ['credentials' => $credentials])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out.');
    }

    public function lookupMember(string $userId): JsonResponse
    {
        $cleanId = strtoupper(trim($userId));
        $member = User::query()
            ->where('user_id', $cleanId)
            ->select(['user_id', 'user_name', 'status'])
            ->first();

        if (! $member) {
            return response()->json(['found' => false, 'message' => 'Member ID not found'], 404);
        }

        return response()->json([
            'found' => true,
            'user_id' => $member->user_id,
            'user_name' => $member->user_name,
            'status' => $member->status,
        ]);
    }
}
