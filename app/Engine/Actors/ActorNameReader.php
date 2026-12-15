<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\ActorNameSource;
use App\Engine\Actors\Contracts\ActorNameSourceProvider;
use App\Engine\Domains\DomainRegistry;
use Illuminate\Contracts\Container\Container;
use Override;
use PhpOption\Option;

/**
 * The names of actors, from the users who sign in and from every enabled domain that has some.
 */
final readonly class ActorNameReader implements Contracts\ActorNameReader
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
    #[Override]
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
     * The name of the actor, or its id when no source has its name.
     */
    #[Override]
    public function nameOf(string $actorId): string
    {
        $names = $this->namesOf([$actorId]);

        return Option::fromArraysValue($names, $actorId)->getOrElse($actorId);
    }

    /**
     * Every source of names the enabled domains offer.
     *
     * @return list<ActorNameSource>
     */
    private function sources(): array
    {
        $classes = $this->domains->classesOf(ActorNameSourceProvider::class, self::nameSourcesOf(...));

        return array_map($this->container->make(...), $classes);
    }

    /**
     * The sources of names the domain offers.
     *
     * @param  ActorNameSourceProvider  $domain
     * @return list<class-string<ActorNameSource>>
     */
    private static function nameSourcesOf(ActorNameSourceProvider $domain): array
    {
        return $domain->actorNameSources();
    }
}
