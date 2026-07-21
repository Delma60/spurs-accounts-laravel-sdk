<?php

namespace SpursCloud\Accounts\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use SpursCloud\Accounts\SpursSession;

/**
 * Signs the user in from the shared Spurs cookie, mirroring them into the local
 * users table. Runs on every request, before the session guard resolves.
 *
 * It never force-logs-out: if the cookie is missing we simply leave the existing
 * local session alone, so a transient cookie hiccup can't eject a signed-in user.
 */
class HydrateSpursSession
{
    public function handle(Request $request, Closure $next)
    {
        $claims = SpursSession::verify($request->cookie(config('spurs.cookie', 'spurs_session')));

        if ($claims) {
            $guard = (string) config('spurs.guard', 'web');
            $model = (string) config('spurs.user_model');
            $subColumn = (string) config('spurs.sub_column', 'spurs_sub');

            $current = Auth::guard($guard)->user();

            // Already signed in as this Spurs user — nothing to do.
            if (! $current || (string) ($current->{$subColumn} ?? '') !== (string) $claims['sub']) {
                $user = $model::updateOrCreate(
                    [$subColumn => (string) $claims['sub']],
                    array_filter([
                        'name' => $claims['name'] ?? null,
                        'email' => $claims['email'] ?? null,
                        'email_verified_at' => now(),
                    ], fn ($v) => $v !== null),
                );

                Auth::guard($guard)->login($user);
            }
        }

        return $next($request);
    }
}
