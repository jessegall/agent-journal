<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Http\Data\PageActionData;
use Domain\Chat\Data\AgentPlaceData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Reads who has the places that agents wait for.
 */
final readonly class AgentPlaceReader
{
    /**
     * The most agents named; the others are counted.
     */
    private const int NAMES_LIMIT = 3;

    /**
     * The most turns looked at.
     */
    private const int RUNS_LIMIT = 50;

    public function __construct(
        private DriverRunStore $runs,
        private AgentsApi $agents,
        private CurrentActor $current,
        private UserPermissions $permissions,
    ) {}

    /**
     * The agents at work now, those of the viewer by name, and the way to the setting for who may change it; none while
     * nobody works.
     *
     * @return Option<AgentPlaceData>
     */
    public function holders(): Option
    {
        $actorIds = $this->runs->findMany(DriverRunFilters::all()->inTurn()->limit(self::RUNS_LIMIT))
            ->filter(static fn (DriverRunContract $run): bool => $run->worksInAgentContainer())
            ->pluck('actorId')
            ->unique();

        if ($actorIds->isEmpty()) {
            return new None();
        }

        $viewer = $this->current->actor();
        $filters = AgentFilters::forActors($actorIds->values()->all())->ownedBy($viewer->actorId());

        $names = $this->agents->findMany($filters)
            ->map(static fn (AgentContract $agent): string => $agent->name)
            ->take(self::NAMES_LIMIT)
            ->values();

        $others = $actorIds->count() - $names->count();

        if ($others > 0) {
            $names->push(trans_choice('chat.places.others', $others, ['count' => $others]));
        }

        $action = Option::when(
            $this->permissions->coversAll($viewer),
            static fn (): PageActionData => PageActionData::visit(
                __('chat.places.change'),
                route('settings.resources'),
            ),
        );

        return new Some(new AgentPlaceData(__('chat.places.at_work', ['names' => $names->implode(', ')]), $action));
    }
}
