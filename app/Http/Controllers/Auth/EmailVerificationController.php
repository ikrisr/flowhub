<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Unifica los 3 controladores de verificacion de correo que Breeze genera
 * por separado (EmailVerificationPromptController, EmailVerificationNotifi
 * cationController, VerifyEmailController): mostrar el aviso "revisa tu
 * correo", reenviar el link, y marcar el correo como verificado cuando el
 * usuario hace clic en ese link.
 */
class EmailVerificationController extends Controller
{
    /**
     * Muestra el aviso "verifica tu correo" (o redirige si ya esta verificado).
     */
    public function prompt(Request $request): RedirectResponse|Response
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->intended(route('dashboard', absolute: false))
            : Inertia::render('Auth/VerifyEmail', ['status' => session('status')]);
    }

    /**
     * Reenvia el correo con el link de verificacion.
     */
    public function notify(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }

    /**
     * Marca el correo del usuario autenticado como verificado (link del correo).
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
