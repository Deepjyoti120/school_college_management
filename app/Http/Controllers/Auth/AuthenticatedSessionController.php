<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\SendLoginOtpRequest;
use App\Notifications\Auth\LoginOtpNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => $request->session()->get('status'),
            'otpRequestedEmail' => $request->session()->get('auth.otp.email'),
        ]);
    }

    /**
     * Send an OTP to the requested email address.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function sendOtp(SendLoginOtpRequest $request): RedirectResponse
    {
        $user = $request->loginUser();
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresInMinutes = 10;

        $user->forceFill([
            'login_otp_hash' => Hash::make($otp),
            'login_otp_expires_at' => now()->addMinutes($expiresInMinutes),
            'login_otp_sent_at' => now(),
        ])->save();

        try {
            $user->notify(new LoginOtpNotification($otp, $expiresInMinutes));
        } catch (Throwable $exception) {
            $user->forceFill([
                'login_otp_hash' => null,
                'login_otp_expires_at' => null,
                'login_otp_sent_at' => null,
            ])->save();

            report($exception);

            throw ValidationException::withMessages([
                'email' => __('We could not send the OTP right now. Please verify the mail configuration and try again.'),
            ]);
        }

        $request->session()->put('auth.otp.email', $user->email);

        return back()->with('status', __('A 6-digit OTP has been sent to :email.', [
            'email' => $user->email,
        ]));
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        $request->session()->regenerate();
        $request->session()->forget('auth.otp.email');

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
