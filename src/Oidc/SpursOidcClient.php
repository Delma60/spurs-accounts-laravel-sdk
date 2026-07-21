<?php

namespace SpursCloud\Accounts\Oidc;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Third-party OAuth2 / OpenID Connect client (authorization code + PKCE).
 * Third-party apps require consent and show under the user's "Connected apps" —
 * first-party Spurs apps should use the shared session instead.
 */
class SpursOidcClient
{
    public function __construct(
        private ?string $clientId = null,
        private ?string $clientSecret = null,
        private ?string $redirectUri = null,
        private ?string $issuer = null,
    ) {
        $this->clientId ??= config('spurs.client_id');
        $this->clientSecret ??= config('spurs.client_secret');
        $this->redirectUri ??= config('spurs.redirect');
        $this->issuer ??= rtrim((string) config('spurs.issuer'), '/');
    }

    /**
     * Build the authorize URL. Persist `state` + `code_verifier` (session) and
     * redirect the user to `url`.
     *
     * @return array{url:string,state:string,code_verifier:string}
     */
    public function authorizationUrl(): array
    {
        $state = Str::random(40);
        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => config('spurs.scopes', 'openid profile email'),
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        return [
            'url' => $this->issuer.'/oauth/authorize?'.$query,
            'state' => $state,
            'code_verifier' => $verifier,
        ];
    }

    /** Swap the authorization code (+ PKCE verifier) for tokens. */
    public function exchangeCode(string $code, string $codeVerifier): array
    {
        $res = Http::asForm()->acceptJson()->post($this->issuer.'/oauth/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code_verifier' => $codeVerifier,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('[spurs] token exchange failed: '.$res->body());
        }

        return $res->json();
    }

    /** Fetch the user's claims with an access token. */
    public function userInfo(string $accessToken): array
    {
        $res = Http::withToken($accessToken)->acceptJson()->get($this->issuer.'/oauth/userinfo');

        if (! $res->successful()) {
            throw new RuntimeException('[spurs] userinfo failed: '.$res->body());
        }

        return $res->json();
    }

    /** Exchange the code and return the user in one call. */
    public function handleCallback(string $code, string $codeVerifier): array
    {
        $tokens = $this->exchangeCode($code, $codeVerifier);

        return ['tokens' => $tokens, 'user' => $this->userInfo($tokens['access_token'])];
    }
}
