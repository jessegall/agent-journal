<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Contracts\StartPreparationEvent;
use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Models\AgentStart;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Tries the start of every agent that waits for its folder or its image again as soon as one is ready, without waiting for
 * its next try.
 */
final readonly class ReplyAfterPreparation
{
    public function __construct(
        private ActorResolver $actors,
        private ReplyTriggerResolver $triggers,
        private Dispatcher $jobs,
    ) {}

    /**
     * Queues the reply of each waiting agent; one whose start still waits for more goes on waiting.
     */
    public function handle(StartPreparationEvent $event): void
    {
        foreach (AgentStart::query()->withStatus(AgentStartStatus::Running)->get() as $start) {
            if (array_any($start->stepsThatAre(StartStepStatus::Running), self::isPreparation(...))) {
                $this->replyFor($start);
            }
        }
    }

    /**
     * Queues the reply the start is for.
     */
    private function replyFor(AgentStart $start): void
    {
        $actor = $this->actors->actorOf($start->actor_id);

        foreach ($this->triggers->triggersFor($actor) as $trigger) {
            if ($trigger->inboxId === $start->inbox_id) {
                $this->jobs->dispatch(
                    new ReplyToMessage($start->actor_id, $start->inbox_id, $trigger->id, isEarly: true),
                );
            }
        }
    }

    /**
     * Whether the start waits for the step.
     */
    private static function isPreparation(StartStep $step): bool
    {
        return $step->isPreparation();
    }
}
