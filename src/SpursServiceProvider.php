<?php

namespace SpursCloud\Accounts;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use SpursCloud\Accounts\Http\Middleware\HydrateSpursSession;
use SpursCloud\Accounts\Oidc\SpursOidcClient;

class SpursServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/spurs.php', 'spurs');

        $this->app->singleton(Spurs::class, fn () => new Spurs());
        $this->app->bind(SpursOidcClient::class, fn () => new SpursOidcClient());
    }

    public function boot(Kernel $kernel): void
    {
        $this->publishes([
            __DIR__.'/../config/spurs.php' => config_path('spurs.php'),
        ], 'spurs-config');

        // Sign the user in from the shared cookie on every web request. Prepended
        // so it runs before the session guard resolves the current user.
        $kernel->prependMiddlewareToGroup('web', HydrateSpursSession::class);

        // The shared cookie is signed by Accounts and read raw by every app, so
        // it must be exempt from this app's cookie encryption.
        $this->exemptSharedCookieFromEncryption();
    }

    /**
     * Laravel encrypts cookies with the app's own APP_KEY. Each Spurs app has a
     * different key, so the shared session cookie must be left untouched.
     */
    private function exemptSharedCookieFromEncryption(): void
    {
        $cookie = (string) config('spurs.cookie', 'spurs_session');

        if (class_exists(\Illuminate\Cookie\Middleware\EncryptCookies::class)) {
            \Illuminate\Cookie\Middleware\EncryptCookies::except($cookie);
        }
    }
}
