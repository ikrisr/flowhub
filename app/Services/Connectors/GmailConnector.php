<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

/**
 * Adaptador OAuth para Gmail. Comparte las credenciales de cliente OAuth con
 * el login de Google ("google" en config/services.php), pero es un conector
 * de automatizacion distinto (scopes de Gmail, no de identidad) con su propio
 * redirect_uri, por eso se arma con Socialite::buildProvider() en vez de
 * Socialite::driver('google') -asi convive con el login sin pisarse-.
 * access_type=offline + prompt=consent aseguran que Google entregue
 * refresh_token (si no, solo lo manda la primera vez que el usuario autoriza).
 */
class GmailConnector implements ConnectorInterface, ActionExecutable
{
    public function name(): string
    {
        return 'gmail';
    }

    public function scopes(): array
    {
        return Config::get('services.gmail.scopes', [
            'openid',
            'email',
            'https://www.googleapis.com/auth/gmail.send',
        ]);
    }

    protected function provider(): GoogleProvider
    {
        return Socialite::buildProvider(GoogleProvider::class, [
            'client_id' => Config::get('services.google.client_id'),
            'client_secret' => Config::get('services.google.client_secret'),
            'redirect' => route('connections.callback', 'gmail'),
        ]);
    }

    public function redirect(): RedirectResponse
    {
        return $this->provider()
            ->scopes($this->scopes())
            ->with(['access_type' => 'offline', 'prompt' => 'consent'])
            ->redirect();
    }

    public function handleCallback(Request $request): array
    {
        $googleUser = $this->provider()->user();

        return [
            'provider_account_id' => (string) $googleUser->getId(),
            'provider_account_name' => $googleUser->getEmail() ?? $googleUser->getName(),
            'access_token' => $googleUser->token,
            'refresh_token' => $googleUser->refreshToken ?? null,
            'token_type' => 'bearer',
            'expires_at' => $googleUser->expiresIn ? Carbon::now()->addSeconds($googleUser->expiresIn) : null,
            'scopes' => $this->scopes(),
            'meta' => [
                'avatar' => $googleUser->getAvatar(),
            ],
        ];
    }

    public function refreshToken(Connection $connection): Connection
    {
        if (! $connection->refresh_token) {
            return $connection;
        }

        $token = $this->provider()->refreshToken($connection->refresh_token);

        $connection->update([
            'access_token' => $token->token,
            'refresh_token' => $token->refreshToken ?? $connection->refresh_token,
            'expires_at' => $token->expiresIn ? Carbon::now()->addSeconds($token->expiresIn) : null,
        ]);

        return $connection->fresh();
    }

    public function supportsTokenRefresh(): bool
    {
        return true;
    }

    public function actionTypes(): array
    {
        return [
            [
                'type' => 'send_email',
                'label' => 'Enviar correo',
                'description' => 'Envía un correo desde la cuenta de Gmail conectada.',
                'fields' => [
                    ['name' => 'to', 'label' => 'Destinatarios', 'type' => 'email_list', 'required' => true],
                    ['name' => 'subject', 'label' => 'Asunto', 'type' => 'text', 'required' => true],
                    ['name' => 'body', 'label' => 'Cuerpo del mensaje', 'type' => 'textarea', 'required' => true],
                ],
            ],
        ];
    }

    /**
     * Aquí sí usamos el access_token propio de $connection: el scope gmail.send delegado por el usuario es justamente
     * para esto, no hace falta un bot de aplicación.
     */
    public function execute(string $type, array $config, array $input, Connection $connection): array
    {
        if ($type !== 'send_email') {
            throw new \InvalidArgumentException("GmailConnector no soporta el tipo de acción [{$type}].");
        }

        if ($connection->isExpired()) {
            $connection = $this->refreshToken($connection);
        }

        $raw = $this->buildRawMessage($this->normalizeRecipients($config['to']), $config['subject'], $config['body']);

        $response = Http::withToken($connection->access_token)
            ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', [
                'raw' => $raw,
            ])
            ->throw();

        return [
            'success' => true,
            'output' => ['message_id' => $response->json('id')],
        ];
    }

    /**
     * El campo "to" lo guardamos como array), pero automatizaciones creadas antes de
     * soportar varios destinatarios lo tienen como string simple.
     */
    protected function normalizeRecipients(array|string $to): string
    {
        $recipients = is_array($to) ? $to : [$to];

        return collect($recipients)
            ->map(fn ($email) => trim((string) $email))
            ->filter()
            ->implode(', ');
    }

    /**
     * Agregamos Content-Transfer-Encoding explícito para no depender
     * del 7bit por defecto con texto que tiene bytes 
     */
    protected function buildRawMessage(string $to, string $subject, string $body): string
    {
        $encodedSubject = mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");

        $message = "To: {$to}\r\n"
            ."Subject: {$encodedSubject}\r\n"
            ."Content-Type: text/plain; charset=UTF-8\r\n"
            ."Content-Transfer-Encoding: 8bit\r\n"
            ."\r\n"
            .$body;

        return rtrim(strtr(base64_encode($message), '+/', '-_'), '=');
    }
}
