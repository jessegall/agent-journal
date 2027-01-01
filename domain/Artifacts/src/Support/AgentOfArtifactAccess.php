<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\WorkerAccess;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Who may write to the agent an artifact belongs to: who may put it to work, or shares a chat with it.
 */
final readonly class AgentOfArtifactAccess
{
    public function __construct(
        private WorkerAccess $workers,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The agent, when the actor may write to it; none when not.
     *
     * @param  Actor  $actor
     * @param  Actor  $agent
     * @return Option<Actor>
     */
    public function writableBy(Actor $actor, Actor $agent): Option
    {
        if ($this->isOpenTo($actor, $agent->actorId())) {
            return new Some($agent);
        }

        return new None();
    }

    /**
     * Whether the actor may write to the agent; nobody writes to themself.
     */
    public function isOpenTo(Actor $actor, string $agentActorId): bool
    {
        if ($agentActorId === $actor->actorId()) {
            return false;
        }

        if ($this->workers->isOpenTo($actor, $agentActorId)) {
            return true;
        }

        $filters = InboxFilters::forActor($actor)->withAnyOf([$agentActorId])->matching(ArchiveFilter::Active);

        return $this->inboxes->exists($filters);
    }
}
