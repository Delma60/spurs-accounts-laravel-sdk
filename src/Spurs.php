<?php

namespace SpursCloud\Accounts;

use Illuminate\Support\Facades\Auth;

/**
 * Convenience helpers for talking about Spurs Accounts in a Laravel app.
 * Resolved through the `Spurs` facade.
 */
class Spurs
{
    /** Spurs Accounts base URL (baked into the SDK config). */
    public function issuer(): string
    {
        return rtrim((string) config('spurs.issuer'), '/');
    }

    /** Where to send a signed-out visitor; Accounts bounces them back. */
    public function loginUrl(?string $returnTo = null): string
    {
        $returnTo ??= url()->current();

        return $this->issuer().'/sso/continue?return_to='.urlencode($returnTo);
    }

    /** Full Spurs sign-out (clears the shared cookie for every app). */
    public function logoutUrl(?string $returnTo = null): string
    {
        $url = $this->issuer().'/logout';

        return $returnTo ? $url.'?return_to='.urlencode($returnTo) : $url;
    }

    /** Manage-account URL, for the shared avatar menu. */
    public function accountUrl(): string
    {
        return $this->issuer().'/me';
    }

    /** The locally mirrored user for the current Spurs session, if any. */
    public function user()
    {
        return Auth::guard((string) config('spurs.guard', 'web'))->user();
    }

    /** The Spurs account id (`sub`) of the current user — your cross-app key. */
    public function sub(): ?string
    {
        $user = $this->user();
        $column = (string) config('spurs.sub_column', 'spurs_sub');

        return $user?->{$column};
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }
}
