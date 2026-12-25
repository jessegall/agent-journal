<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Domain;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Str;
use ReflectionAttribute;
use ReflectionClass;

/**
 * Finds the domains a test of a domain runs with: its own, those it requires, and the optional ones it is marked for.
 */
final readonly class NeededDomainReader
{
    public function __construct(private Container $container) {}

    /**
     * The listed domains the test needs, in their order; all of them for a test that belongs to no domain. The core domains
     * always run, so they are no part of the list.
     *
     * @param  class-string  $test
     * @param  list<class-string<Domain>>  $listed
     * @return list<class-string<Domain>>
     */
    public function neededBy(string $test, array $listed): array
    {
        if (! str_starts_with($test, 'Domain\\')) {
            return $listed;
        }

        $optional = array_map(
            static fn (ReflectionAttribute $mark): string => $mark->newInstance()->domain,
            new ReflectionClass($test)->getAttributes(RequiresOptionalDomain::class),
        );

        $needed = $this->withRequired([...$this->ownerOf($test, $listed), ...$optional], []);

        return array_values(array_intersect($listed, $needed));
    }

    /**
     * The listed domain whose folder holds the test; none for a core domain.
     *
     * @param  class-string  $test
     * @param  list<class-string<Domain>>  $listed
     * @return list<class-string<Domain>>
     */
    private function ownerOf(string $test, array $listed): array
    {
        return array_values(array_filter(
            $listed,
            static fn (string $domain): bool => str_starts_with($test, Str::beforeLast($domain, '\\').'\\'),
        ));
    }

    /**
     * The domains with all they require, those of the required ones too.
     *
     * @param  list<class-string<Domain>>  $domains
     * @param  list<class-string<Domain>>  $known
     * @return list<class-string<Domain>>
     */
    private function withRequired(array $domains, array $known): array
    {
        foreach (array_diff($domains, $known) as $domain) {
            $known = $this->withRequired(
                $this->container->make($domain)->dependencies()->required,
                [...$known, $domain],
            );
        }

        return $known;
    }
}
