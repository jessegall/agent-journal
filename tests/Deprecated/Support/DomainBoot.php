<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Domains\Domain;

/**
 * The domains a test boots: the domains it names and every domain they require, directly or through another.
 */
final readonly class DomainBoot
{
    /**
     * The namespace the test modules live under, beside the installed domains.
     */
    private const string TEST_MODULES = 'Tests\\Fixtures\\Modules\\';

    /**
     * @param  class-string<Domain>  ...$domains
     * @return list<class-string<Domain>>
     */
    public static function withRequirements(string ...$domains): array
    {
        $booted = [];
        $pending = $domains;

        while ($pending !== []) {
            $next = array_shift($pending);

            if (in_array($next, $booted, true)) {
                continue;
            }

            $booted[] = $next;
            array_push($pending, ...new $next()->requires());
        }

        return $booted;
    }

    /**
     * The installed domains a test module needs, with their own requirements, and not the test modules themselves:
     * a test that installs the modules boots what they require without naming it.
     *
     * @param  class-string<Domain>  ...$modules
     * @return list<class-string<Domain>>
     */
    public static function requiredBy(string ...$modules): array
    {
        return array_values(array_filter(
            self::withRequirements(...$modules),
            fn (string $domain) => ! str_starts_with($domain, self::TEST_MODULES),
        ));
    }
}
