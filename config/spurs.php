<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Spurs Accounts issuer
    |--------------------------------------------------------------------------
    | Baked into the SDK — apps don't normally set this. Override only when
    | pointing at a local or staging Accounts instance.
    */
    'issuer' => rtrim(env('SPURS_ISSUER', 'https://accounts.spurs.com.ng'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Shared session
    |--------------------------------------------------------------------------
    | First-party Spurs apps read one signed cookie issued by Accounts. The
    | secret is shared across the platform and must never reach the browser.
    */
    'session_secret' => env('SPURS_SESSION_SECRET'),
    'cookie' => env('SPURS_COOKIE', 'spurs_session'),

    /*
    | Cookie domain. Locally the cookie is host-scoped, so every app must run on
    | the SAME host (all 127.0.0.1 or all localhost). In production use a shared
    | parent domain, e.g. ".spurs.com.ng".
    */
    'cookie_domain' => env('SPURS_COOKIE_DOMAIN'),
    'cookie_secure' => env('SPURS_COOKIE_SECURE', false),
    'ttl_days' => env('SPURS_SESSION_TTL_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Local user mapping
    |--------------------------------------------------------------------------
    | The middleware mirrors the Spurs user into your own users table so the
    | rest of your app can rely on Eloquent relations as usual.
    */
    'user_model' => env('SPURS_USER_MODEL', 'App\\Models\\User'),
    'sub_column' => env('SPURS_SUB_COLUMN', 'spurs_sub'),
    'guard' => env('SPURS_GUARD', 'web'),

    /*
    |--------------------------------------------------------------------------
    | Third-party OAuth2 / OIDC
    |--------------------------------------------------------------------------
    | Only needed by third-party apps (these appear under "Connected apps").
    */
    'client_id' => env('SPURS_CLIENT_ID'),
    'client_secret' => env('SPURS_CLIENT_SECRET'),
    'redirect' => env('SPURS_REDIRECT_URI'),
    'scopes' => env('SPURS_SCOPES', 'openid profile email'),

];
