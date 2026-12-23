<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * "Continue with Google" for website customers (not the admin panel).
 *
 * New Google users get a customer account automatically. An existing customer
 * with the same (Google-verified) email is linked to their Google account.
 * Admin accounts can never sign in this way — they use /admin/login.
 */
class GoogleLoginController extends Controller
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')
            ->redirectUrl(route('auth.google.callback'))
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        try {
            $google = Socialite::driver('google')->redirectUrl(route('auth.google.callback'))->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->with('notice', 'Google sign-in was cancelled or did not complete. Please try again.');
        }

        $email = Str::lower((string) $google->getEmail());
        $verified = (bool) ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false);
        if ($email === '' || ! $verified) {
            return redirect()->route('login')->with('notice', 'Your Google account has no verified email address, so it cannot be used to sign in.');
        }

        $user = User::query()->where('google_id', $google->getId())->first()
            ?? User::query()->where('email', $email)->first();

        if ($user?->is_admin) {
            return redirect()->route('login')->with('notice', 'This is an admin account — please sign in at the admin panel.');
        }

        if (! $user) {
            $user = new User;
            $user->forceFill([
                'name' => $google->getName() ?: Str::before($email, '@'),
                'email' => $email,
                // Random password: the customer can set their own later with "Forgot password".
                'password' => Str::password(32),
                'email_verified_at' => now(),
            ]);
        }
        if (! $user->google_id) {
            $user->forceFill(['google_id' => $google->getId()]);
        }
        $user->save();

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('account'));
    }
}
