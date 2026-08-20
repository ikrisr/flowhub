<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use PragmaRX\Google2FA\Google2FA;

class ProfileController extends Controller
{
    public function edit(
        Request $request,
        Google2FA $google2fa
    ): Response {
        $user = $request->user();

        $twoFactorQrCode = null;

        /*
         * Mostramos el QR solamente mientras el usuario está
         * configurando 2FA y todavía no lo confirmó.
         */
        if (
            $user->two_factor_secret
            && ! $user->hasTwoFactorEnabled()
        ) {
            $otpAuthUrl = $google2fa->getQRCodeUrl(
                config('app.name', 'FlowHub'),
                $user->email,
                $user->two_factor_secret
            );

            $writer = new Writer(
                new ImageRenderer(
                    new RendererStyle(220),
                    new SvgImageBackEnd()
                )
            );

            $twoFactorQrCode =
                'data:image/svg+xml;base64,'.
                base64_encode(
                    $writer->writeString($otpAuthUrl)
                );
        }

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' =>
                $user instanceof
                \Illuminate\Contracts\Auth\MustVerifyEmail,

            'status' => session('status'),

            'twoFactorEnabled' =>
                $user->hasTwoFactorEnabled(),

            'twoFactorPending' =>
                ! $user->hasTwoFactorEnabled()
                && ! is_null($user->two_factor_secret),

            'twoFactorQrCode' =>
                $twoFactorQrCode,

            'twoFactorSecret' =>
                ! $user->hasTwoFactorEnabled()
                    ? $user->two_factor_secret
                    : null,

            'twoFactorRecoveryCodes' =>
                $user->hasTwoFactorEnabled()
                    ? ($user->two_factor_recovery_codes ?? [])
                    : [],
        ]);
    }

    public function update(
        ProfileUpdateRequest $request
    ): RedirectResponse {
        $request->user()->fill(
            $request->validated()
        );

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    public function destroy(
        Request $request
    ): RedirectResponse {
        $request->validate([
            'password' => [
                'required',
                'current_password',
            ],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
