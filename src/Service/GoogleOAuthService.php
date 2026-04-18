<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class GoogleOAuthService
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function __construct(
        #[Autowire('%env(GOOGLE_CLIENT_ID)%')]
        private readonly string $clientId,
        #[Autowire('%env(GOOGLE_CLIENT_SECRET)%')]
        private readonly string $clientSecret,
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function buildAuthorizationUrl(string $redirectUri, string $state): string
    {
        $query = http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'include_granted_scopes' => 'true',
            'prompt' => 'select_account',
        ]);

        return self::AUTH_URL . '?' . $query;
    }

    public function fetchUserProfile(string $authorizationCode, string $redirectUri): array
    {
        $tokenResponse = $this->sendFormRequest(self::TOKEN_URL, [
            'code' => $authorizationCode,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        $accessToken = (string) ($tokenResponse['access_token'] ?? '');
        if ($accessToken === '') {
            throw new \RuntimeException('Google did not return an access token.');
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 15,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\nAuthorization: Bearer {$accessToken}\r\nUser-Agent: CarthageVoyage/1.0\r\n",
            ],
        ]);

        $response = @file_get_contents(self::USERINFO_URL, false, $context);
        if ($response === false) {
            throw new \RuntimeException('Unable to fetch Google user profile.');
        }

        $profile = json_decode($response, true);
        if (!is_array($profile)) {
            throw new \RuntimeException('Invalid Google user profile response.');
        }

        return $profile;
    }

    private function sendFormRequest(string $url, array $payload): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'timeout' => 15,
                'ignore_errors' => true,
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\nUser-Agent: CarthageVoyage/1.0\r\n",
                'content' => http_build_query($payload),
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            throw new \RuntimeException('Unable to contact Google OAuth.');
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Invalid Google OAuth response.');
        }

        if (isset($decoded['error'])) {
            $message = is_scalar($decoded['error']) ? (string) $decoded['error'] : 'google_oauth_error';
            $description = (string) ($decoded['error_description'] ?? '');
            throw new \RuntimeException(trim($message . ' ' . $description));
        }

        return $decoded;
    }
}
