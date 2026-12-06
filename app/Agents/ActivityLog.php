<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Activity\Contracts\ActivityLog as ActivityLogContract;
use App\Agents\Enums\ActivityType;
use App\Agents\Events\ActivityRecorded;
use App\Agents\Models\ActivityEntry;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Dtos\ProjectOwner;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Writes what an agent did as an entry of the agent's project, and notifies open pages once per entry.
 */
final readonly class ActivityLog implements ActivityLogContract
{
    public function __construct(
        private Dispatcher $events,
        private AgentProjects $agents,
    ) {}

    public function record(ActorReference $agent, ActivityType $type, string $subject): void
    {
        $owner = $this->ownerOf($agent);

        $entry = ActivityEntry::create(
            $agent,
            $type,
            $subject,
            $owner,
        );

        $this->events->dispatch(new ActivityRecorded($entry->id));
    }

    /**
     * The acting agent's project; an entry of any other actor names none.
     */
    private function ownerOf(ActorReference $actor): ProjectOwner
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return ProjectOwner::global();
        }

        return $this->agents->projectOf($actor->id);
    }
}
