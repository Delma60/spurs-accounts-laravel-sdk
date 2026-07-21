<?php

namespace SpursCloud\Accounts;

use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * The shared Spurs session token: a compact HS256 JWT signed with a secret every
 * first-party Spurs app knows. Dependency-free (hash_hmac) on purpose.
 */
class SpursSession
{
    /** Verify a token and return its claims, or null when missing/invalid/expired. */
    public static function verify(?string $token): ?array
    {
        if (! $token || substr_count($token, '.') !== 2) {
            return null;
        }

        [$h, $p, $sig] = explode('.', $token);

        $expected = self::b64(hash_hmac('sha256', "$h.$p", (string) config('spurs.session_secret'), true));
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $claims = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
        if (! is_array($claims) || empty($claims['sub'])) {
            return null;
        }
        if (isset($claims['exp']) && time() >= (int) $claims['exp']) {
            return null;
        }

        return $claims;
    }

    /**
     * Issue a session token. Only Spurs Accounts should call this — consumer
     * apps verify, they never mint sessions.
     */
    public static function issue(array $user, ?int $ttlDays = null): string
    {
        $ttl = ($ttlDays ?? (int) config('spurs.ttl_days', 7)) * 86400;

        $header = self::b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::b64(json_encode([
            'sub' => (string) $user['sub'],
            'name' => $user['name'] ?? null,
            'email' => $user['email'] ?? null,
            'email_verified' => $user['email_verified'] ?? null,
            'iat' => time(),
            'exp' => time() + $ttl,
        ]));
        $sig = self::b64(hash_hmac('sha256', "$header.$payload", (string) config('spurs.session_secret'), true));

        return "$header.$payload.$sig";
    }

    /** The cookie carrying a freshly issued session (Accounts sets this on login). */
    public static function cookie(string $token): SymfonyCookie
    {
        return Cookie::make(
            name: (string) config('spurs.cookie', 'spurs_session'),
            value: $token,
            minutes: (int) config('spurs.ttl_days', 7) * 24 * 60,
            path: '/',
            domain: config('spurs.cookie_domain'),
            secure: (bool) config('spurs.cookie_secure', false),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    /** Clear the shared cookie (full Spurs sign-out). */
    public static function forget(): SymfonyCookie
    {
        return Cookie::forget((string) config('spurs.cookie', 'spurs_session'), '/', config('spurs.cookie_domain'));
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
