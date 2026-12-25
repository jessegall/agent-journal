<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\Dto\RecordReceiver;
use App\Http\Pages\Contracts\RecordReceiverSource;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * Offers the main agents of the viewer; an owner of the journal gets those of every user.
 */
final readonly class AgentReceivers implements RecordReceiverSource
{
    /**
     * The most agents it offers, the newest ones.
     */
    private const int AGENT_MAXIMUM = 200;

    public function __construct(
        private CurrentActor $current,
        private AgentsApi $agents,
        private ActorUserReader $users,
        private JournalOwners $owners,
        private DriverRegistry $drivers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receivers(): array
    {
        return $this->agents->findMany($this->offeredAgents()->limit(self::AGENT_MAXIMUM))
            ->map(fn (AgentContract $agent): RecordReceiver => new RecordReceiver(
                $agent->actorId,
                $agent->name,
                $this->drivers->markOf($agent->driver),
            ))
            ->values()
            ->all();
    }

    /**
     * The main agents the viewer may give something to.
     */
    private function offeredAgents(): AgentFilters
    {
        $filters = AgentFilters::main()->listed();
        $viewer = $this->current->actor();

        if ($this->owners->includes($viewer)) {
            return $filters;
        }

        return $filters->ownedBy($this->users->userIdOf($viewer->actorId()));
    }
}
