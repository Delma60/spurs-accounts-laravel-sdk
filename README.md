# spurs-cloud/accounts-laravel

The **Spurs Accounts SDK** for Laravel.

| Mode | Who | How it works |
| --- | --- | --- |
| **Shared session** | First-party Spurs apps (cloud, …) | Reads the `spurs_session` cookie issued by Accounts. One sign-in covers every app, no consent, and the app never appears under "Connected apps". |
| **OAuth2 / OIDC** | Third-party apps | Authorization-code flow with PKCE. Requires consent and shows under "Connected apps". |

---

## Install (from GitHub)

`composer.json`:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/spurs-cloud/accounts-laravel" }
  ]
}
```

```bash
composer require spurs-cloud/accounts-laravel:dev-main
```

The service provider is auto-discovered. Publish the config if you want to tweak it:

```bash
php artisan vendor:publish --tag=spurs-config
```

---

## Configuration

The **issuer ships with the SDK** — apps only set the shared secret:

```bash
SPURS_SESSION_SECRET=<shared HS256 secret>

# optional, dev/staging only
SPURS_ISSUER=http://127.0.0.1:8000
```

Your `users` table needs a column to hold the Spurs account id:

```php
$table->string('spurs_sub')->nullable()->unique();
$table->string('password')->nullable()->change();  // SSO users have no password
```

---

## First-party apps (shared session)

Nothing to wire — the provider prepends `HydrateSpursSession` to the `web` group,
so users are signed in automatically and `Auth::user()` works as usual.

Send guests to Accounts instead of a local login page (`bootstrap/app.php`):

```php
use SpursCloud\Accounts\Facades\Spurs;

->withMiddleware(function (Middleware $middleware) {
    $middleware->redirectGuestsTo(fn () => Spurs::loginUrl(url()->current()));
})
```

Then anywhere:

```php
Spurs::check();        // signed in?
Spurs::user();         // local User model
Spurs::sub();          // Spurs account id — your cross-app key
Spurs::accountUrl();   // .../me   (for the avatar menu)
Spurs::logoutUrl();    // full Spurs sign-out
```

> **Host matters.** The shared cookie is scoped to a host: in development every
> Spurs app must run on the *same* host (all `127.0.0.1` or all `localhost`).
> In production set `SPURS_COOKIE_DOMAIN=.spurs.com.ng` and `SPURS_COOKIE_SECURE=true`.

---

## Third-party apps (OAuth2 / OIDC)

```php
use SpursCloud\Accounts\Oidc\SpursOidcClient;

// 1. start login
$oidc = app(SpursOidcClient::class);
['url' => $url, 'state' => $state, 'code_verifier' => $verifier] = $oidc->authorizationUrl();
session(['spurs_state' => $state, 'spurs_verifier' => $verifier]);
return redirect($url);

// 2. on your callback route (after checking state matches)
['user' => $user] = $oidc->handleCallback($request->query('code'), session('spurs_verifier'));
```

Set `SPURS_CLIENT_ID`, `SPURS_CLIENT_SECRET` and `SPURS_REDIRECT_URI`.

---

## Issuing sessions (Accounts only)

`SpursSession::issue()` / `::cookie()` / `::forget()` exist for Spurs Accounts
itself. Consumer apps only ever **verify** — they never mint sessions.

```php
return redirect('/')->withCookie(SpursSession::cookie(SpursSession::issue([
    'sub' => (string) $user->id, 'name' => $user->name, 'email' => $user->email,
])));
```
