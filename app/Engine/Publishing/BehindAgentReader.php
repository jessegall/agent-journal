<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\InternalAgentSource;
use App\Engine\Publishing\Contracts\InternalAgentSourceProvider;
use App\Engine\Publishing\Dto\BehindAgent;
use App\Engine\Publishing\Models\AgentPublication;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads which agents would get other files from a publish, from what is kept with their publications; it gathers no
 * files itself.
 */
final readonly class BehindAgentReader
{
    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
    ) {}

    /**
     * The agents that are behind, or whose last delivery failed.
     *
     * @param  Option<list<string>>  $among  the only agents to look at; every agent without them
     * @return list<BehindAgent>
     */
    public function agents(Option $among = new None()): array
    {
        $internalIds = $this->internalActorIds();
        $publications = $this->behindPublications($among);

        return $publications->map(static function (AgentPublication $publication) use ($internalIds): BehindAgent {
            $isInternal = in_array($publication->actor_id, $internalIds, true);

            return BehindAgent::of($publication, $isInternal);
        })->values()->all();
    }

    /**
     * The publications that are behind, of the given agents or of every agent.
     *
     * @param  Option<list<string>>  $among
     * @return Collection<int, AgentPublication>
     */
    private function behindPublications(Option $among = new None()): Collection
    {
        return $among->map(static fn (array $ids): Collection => AgentPublication::query()->behind()->ofActors($ids)->get())
            ->getOrCall(static fn (): Collection => AgentPublication::query()->behind()->get());
    }

    /**
     * The ids of the agents the journal uses for itself.
     *
     * @return list<string>
     */
    private function internalActorIds(): array
    {
        $classes = $this->domains->classesOf(InternalAgentSourceProvider::class, self::sourcesOf(...));
        $actorIds = [];

        foreach ($classes as $class) {
            array_push($actorIds, ...$this->container->make($class)->internalActorIds());
        }

        return $actorIds;
    }

    /**
     * The sources a domain lists.
     *
     * @param  InternalAgentSourceProvider  $domain
     * @return list<class-string<InternalAgentSource>>
     */
    private static function sourcesOf(InternalAgentSourceProvider $domain): array
    {
        return $domain->internalAgentSources();
    }
}
