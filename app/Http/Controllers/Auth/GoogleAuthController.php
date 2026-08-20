<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();

        $user = User::where(
            'google_id',
            $googleUser->getId()
        )->first();

        if (! $user) {
            $user = User::where(
                'email',
                $googleUser->getEmail()
            )->first();

            if ($user) {
                $user->forceFill([
                    'google_id' => $googleUser->getId(),
                ])->save();
            } else {
                $user = User::create([
                    'name' =>
                        $googleUser->getName()
                        ?? $googleUser->getNickname(),

                    'email' => $googleUser->getEmail(),

                    'google_id' => $googleUser->getId(),

                    'email_verified_at' => now(),

                    'password' => null,
                ]);
            }
        }

        if (! $user->hasVerifiedEmail()) {
            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();
        }

        /*
         * Google ya completó el primer factor.
         * Si el usuario tiene 2FA, todavía pedimos OTP.
         */
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put([
                'two_factor_user_id' => $user->id,
                'two_factor_remember' => true,
            ]);

            $request->session()->regenerate();

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, remember: true);

        $request->session()->regenerate();

        return redirect()->intended(
            route('dashboard')
        );
    }
}
