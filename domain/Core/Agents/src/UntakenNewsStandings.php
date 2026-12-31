<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Closure;
use Domain\Core\Agents\Dto\UntakenNews;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\UntakenNewsState;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the news each of the agents is shown to take none of, by its actor; an agent that takes its news is left out.
 *
 * @implements ResultFormat<Collection<string, UntakenNews>>
 */
final readonly class UntakenNewsStandings implements ResultFormat
{
    public function __construct(private KnownFrameReader $frames) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, Agent> $agents
         */
        $agents = $filters->recordsOf($query);

        $actorIds = $agents->toBase()->pluck('actor_id')->values()->all();
        $standings = [];

        foreach ($this->frames->statesLikeEach($actorIds, UntakenNewsState::class) as $actorId => $states) {
            foreach (array_merge(...array_map(self::newsOf(...), $states)) as $news) {
                $standings[$actorId] = $news;
            }
        }

        return new Collection($standings);
    }

    /**
     * The news the state has its agent shown for, if any.
     *
     * @param  ActorState  $state
     * @return list<UntakenNews>
     */
    private static function newsOf(ActorState $state): array
    {
        if (! $state instanceof UntakenNewsState) {
            return [];
        }

        return [...$state->shown()];
    }
}
