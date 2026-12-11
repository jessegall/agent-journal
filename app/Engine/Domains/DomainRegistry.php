<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Domain;
use Illuminate\Container\Container;

/**
 * The domains the journal runs, as config/journal.php lists them by their class.
 */
final readonly class DomainRegistry
{
    /**
     * @param  list<class-string<Domain>>  $classes
     */
    public function __construct(private array $classes) {}

    /**
     * Each enabled domain whose required domains are enabled too, made by the container. A domain that requires a
     * missing domain is left out, and so is every domain that requires that one.
     *
     * @return list<Domain>
     */
    public function domains(): array
    {
        $container = Container::getInstance();
        $domains = array_map(static fn (string $class) => $container->make($class), $this->classes);

        do {
            $before = count($domains);
            $domains = self::withRequirementsMet($domains);
        } while (count($domains) < $before);

        return $domains;
    }

    /**
     * The domains whose required domains are all among them; one pass, so a domain left out can leave out another.
     *
     * @param  list<Domain>  $domains
     * @return list<Domain>
     */
    private static function withRequirementsMet(array $domains): array
    {
        $kept = [];

        foreach ($domains as $domain) {
            if (self::hasRequirementsAmong($domain, $domains)) {
                $kept[] = $domain;
            }
        }

        return $kept;
    }

    /**
     * Whether every domain the domain requires is among the domains kept so far.
     *
     * @param  list<Domain>  $domains
     */
    private static function hasRequirementsAmong(Domain $domain, array $domains): bool
    {
        $classes = array_map(static fn (Domain $kept): string => $kept::class, $domains);

        return array_diff($domain->requires(), $classes) === [];
    }
}
