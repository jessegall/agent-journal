<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorNameSource;
use App\Engine\Actors\Contracts\ActorNameSourceProvider;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use Illuminate\Contracts\Container\Container;

/**
 * The names of actors, from the users who sign in and from every enabled domain that has some.
 */
final readonly class ActorNameReader
{
    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
        private UserNameReader $users,
    ) {}

    /**
     * The names of the actors any source has, by actor id.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array
    {
        $names = $this->users->namesOf($actorIds);

        foreach ($this->sources() as $source) {
            $names = [
                ...$names,
                ...$source->namesOf($actorIds),
            ];
        }

        return $names;
    }

    /**
     * Every source of names the enabled domains offer.
     *
     * @return list<ActorNameSource>
     */
    private function sources(): array
    {
        $sources = [];

        foreach ($this->domains->domains() as $domain) {
            $made = $this->sourcesOf($domain);
            array_push($sources, ...$made);
        }

        return $sources;
    }

    /**
     * The sources one domain offers; none for a domain that has no names.
     *
     * @return list<ActorNameSource>
     */
    private function sourcesOf(Domain $domain): array
    {
        if (! $domain instanceof ActorNameSourceProvider) {
            return [];
        }

        $classes = $domain->actorNameSources();

        return array_map($this->container->make(...), $classes);
    }
}
