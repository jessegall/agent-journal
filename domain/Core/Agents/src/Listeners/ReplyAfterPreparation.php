<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Tries the start of every agent that waits for its folder or its image again as soon as one is ready, without waiting for
 * its next try.
 */
final readonly class ReplyAfterPreparation
{
    public function __construct(
        private ActorResolver $actors,
        private InboxesApi $inboxes,
        private Dispatcher $jobs,
        private ReplyTriggerResolver $triggers,
    ) {}

    /**
     * Queues the reply of each agent whose start waits for what is ready; one that still waits for more goes on waiting.
     */
    public function handle(StartPreparationEvent $event): void
    {
        foreach ($event->preparedStep() as $step) {
            $this->replyAt($step, $event);
        }
    }

    /**
     * Queues the reply of each agent of the event whose start is at the step.
     */
    private function replyAt(StartStep $step, StartPreparationEvent $event): void
    {
        $starts = AgentStart::query()->withStatus(AgentStartStatus::Running);

        foreach ($event->preparedFor() as $actorId) {
            $starts->forActorId($actorId);
        }

        foreach ($starts->inPartsById() as $start) {
            if (in_array($step, $start->stepsThatAre(StartStepStatus::Running), true)) {
                $this->replyFor($start);
            }
        }
    }

    /**
     * Queues the reply to the newest message that waits in the inbox of the start, which takes the others along.
     */
    private function replyFor(AgentStart $start): void
    {
        $filters = MessageFilters::inInbox($start->inbox_id)
            ->unreadBy($this->actors->actorOf($start->actor_id))
            ->last(1);

        foreach ($this->inboxes->findMessages($filters, new Ids()) as $messageId) {
            $reply = new ReplyToMessage($start->actor_id, $start->inbox_id, $messageId, isEarly: true);

            $this->jobs->dispatch($reply->startingFirstWhen($this->triggers->isAnyFromUser([$messageId])));
        }
    }
}
