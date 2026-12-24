<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Ids;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;

/**
 * Has a start that no turn works on fail, and keeps the messages it was for.
 */
final readonly class WaitingStartFailer
{
    public function __construct(
        private InboxTurnRunner $runner,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * Fails the start as its agent, with its messages waiting for Resume. A start whose messages are gone ends instead.
     */
    public function fail(AgentStart $start, StartFailureData $failure): void
    {
        $agent = $this->actors->actorOf($start->actor_id);
        $filters = MessageFilters::inInbox($start->inbox_id)->waitingFor($agent);
        $waitingIds = $this->inboxes->findMessages($filters, new Ids());

        $this->current->actingAs($start->actor_id, function () use ($start, $waitingIds, $failure): void {
            if ($waitingIds === []) {
                $this->runner->leaveStart($start->actor_id, $start->inbox_id);

                return;
            }

            $this->runner->keepWaiting($start->actor_id, $start->inbox_id, $waitingIds, $failure);
        });
    }
}
