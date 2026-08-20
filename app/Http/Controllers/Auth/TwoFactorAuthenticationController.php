<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthenticationController extends Controller
{
    /**
     * Inicia la configuración del 2FA.
     */
    public function enable(
        Request $request,
        Google2FA $google2fa
    ): RedirectResponse {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()
                ->route('profile.edit')
                ->with('status', 'El 2FA ya está activado.');
        }

        if (! $user->two_factor_secret) {
            $user->two_factor_secret = $google2fa->generateSecretKey();
            $user->two_factor_recovery_codes = null;
            $user->two_factor_confirmed_at = null;
            $user->save();
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Escaneá el código QR y confirmá el código de 6 dígitos.');
    }

    /**
     * Confirma que el código de Google Authenticator funciona.
     */
    public function confirm(
        Request $request,
        Google2FA $google2fa
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();

        if (! $user->two_factor_secret) {
            throw ValidationException::withMessages([
                'code' => 'Primero debés iniciar la configuración del 2FA.',
            ]);
        }

        if (! $google2fa->verifyKey(
            $user->two_factor_secret,
            $validated['code'],
            1
        )) {
            throw ValidationException::withMessages([
                'code' => 'El código de verificación no es válido.',
            ]);
        }

        $user->two_factor_confirmed_at = now();
        $user->two_factor_recovery_codes = $this->generateRecoveryCodes();
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Autenticación en dos pasos activada correctamente.');
    }

    /**
     * Desactiva completamente el 2FA.
     */
    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Autenticación en dos pasos desactivada.');
    }

    /**
     * Genera nuevos códigos de recuperación.
     */
    public function regenerateRecoveryCodes(
        Request $request
    ): RedirectResponse {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('profile.edit');
        }

        $user->two_factor_recovery_codes =
            $this->generateRecoveryCodes();

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Se generaron nuevos códigos de recuperación.');
    }

    /**
     * Pantalla que se muestra después del primer factor.
     */
    public function challenge(Request $request): Response|RedirectResponse
    {
        $userId = $request->session()->get('two_factor_user_id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget([
                'two_factor_user_id',
                'two_factor_remember',
            ]);

            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    /**
     * Valida OTP o código de recuperación y completa el login.
     */
    public function verifyChallenge(
        Request $request,
        Google2FA $google2fa
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $userId = $request->session()->get('two_factor_user_id');
        $user = User::find($userId);

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'code' => 'La sesión de autenticación expiró. Iniciá sesión nuevamente.',
            ]);
        }

        $code = strtoupper(trim($validated['code']));
        $valid = false;

        /*
         * Código OTP normal de Google Authenticator.
         */
        if (preg_match('/^\d{6}$/', $code)) {
            $valid = $google2fa->verifyKey(
                $user->two_factor_secret,
                $code,
                1
            );
        }

        /*
         * Si no fue OTP válido, comprobamos códigos de recuperación.
         */
        if (! $valid) {
            $recoveryCodes = $user->two_factor_recovery_codes ?? [];

            foreach ($recoveryCodes as $index => $recoveryCode) {
                if (hash_equals(
                    strtoupper($recoveryCode),
                    $code
                )) {
                    unset($recoveryCodes[$index]);

                    $user->two_factor_recovery_codes =
                        array_values($recoveryCodes);

                    $user->save();

                    $valid = true;

                    break;
                }
            }
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'El código de autenticación no es válido.',
            ]);
        }

        $remember = (bool) $request
            ->session()
            ->get('two_factor_remember', false);

        $request->session()->forget([
            'two_factor_user_id',
            'two_factor_remember',
        ]);

        Auth::login($user, $remember);

        $request->session()->regenerate();

        return redirect()->intended(
            route('dashboard', absolute: false)
        );
    }

    /**
     * Códigos para entrar si el usuario pierde el teléfono.
     */
    private function generateRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(
                fn () =>
                    strtoupper(Str::random(5))
                    .'-'.
                    strtoupper(Str::random(5))
            )
            ->all();
    }
}
