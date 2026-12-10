<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Domains\DomainEntry;
use Tests\Deprecated\Support\Exceptions\DomainNotBooted;

/**
 * Refuses to load a class of a domain the running test did not boot; the domain's own tests folder aside. It sees
 * only a class not loaded yet in this process, so it catches a reach a test makes first.
 */
final class DomainLoadGuard
{
    private const string DOMAIN_ROOT = 'Domain\\';

    /**
     * The names of the domains the running test boots; every domain before a test names its own.
     *
     * @var list<string>|null
     */
    private static array|null $booted = null;

    private static bool $isRegistered = false;

    /**
     * From now on only the given domains' classes load.
     *
     * @param  list<class-string>  $domainClasses
     */
    public static function boot(array $domainClasses): void
    {
        self::$booted = array_map(DomainEntry::nameOf(...), $domainClasses);

        if (! self::$isRegistered) {
            spl_autoload_register(self::validate(...), prepend: true);
            self::$isRegistered = true;
        }
    }

    /**
     * Every domain's classes load again, so a test that boots no application is not held to the last test's domains.
     */
    public static function release(): void
    {
        self::$booted = null;
    }

    private static function validate(string $class): void
    {
        if (self::$booted === null || ! str_starts_with($class, self::DOMAIN_ROOT)) {
            return;
        }

        [, $domain, $piece] = [...explode('\\', $class), '', ''];

        if ($piece !== 'Tests' && ! in_array($domain, self::$booted, true)) {
            throw DomainNotBooted::for($class, $domain);
        }
    }
}
