<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Activity\Contracts\ActivityLog as ActivityLogContract;
use App\Agents\Enums\ActivityType;
use App\Agents\Models\ActivityEntry;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Contracts\ServedEnvironment;
use App\Projects\Data\ProjectOwner;
use App\Sessions\Events\ActivityRecorded;
use App\Support\ActorReference;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Writes what an agent did as an entry of the environment the request serves and of the agent's project, and notifies
 * open pages once per entry.
 */
final readonly class ActivityLog implements ActivityLogContract
{
    public function __construct(
        private ServedEnvironment $served,
        private Dispatcher $events,
        private AgentProjects $agents,
    ) {}

    public function record(ActorReference $agent, ActivityType $type, string $subject): void
    {
        $environmentId = $this->served->environmentId();
        $owner = $this->ownerOf($agent);

        $entry = ActivityEntry::create(
            $agent,
            $type,
            $subject,
            $environmentId,
            $owner,
        );

        $this->events->dispatch(new ActivityRecorded($entry->id));
    }

    /**
     * The acting agent's project; an entry of any other actor names none.
     */
    private function ownerOf(ActorReference $actor): ProjectOwner
    {
        if (! $actor->isAgent()) {
            return ProjectOwner::global();
        }

        return $this->agents->projectOf($actor->id);
    }
}
