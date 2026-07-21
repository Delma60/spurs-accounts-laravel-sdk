<?php

namespace SpursCloud\Accounts\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string issuer()
 * @method static string loginUrl(?string $returnTo = null)
 * @method static string logoutUrl(?string $returnTo = null)
 * @method static string accountUrl()
 * @method static mixed user()
 * @method static string|null sub()
 * @method static bool check()
 *
 * @see \SpursCloud\Accounts\Spurs
 */
class Spurs extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \SpursCloud\Accounts\Spurs::class;
    }
}
