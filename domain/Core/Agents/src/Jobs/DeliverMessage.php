<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Support\WaitingMessageReader;
use Domain\Core\Agents\Turns\MessageHandover;
use Domain\Core\Agents\Turns\StartRecorder;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Brings a message to its agent: at once to one that runs in a place of its own, and else with a turn.
 */
final readonly class DeliverMessage implements Job, ShouldQueue
{
    /**
     * @param  ReplyToMessage  $reply
     * @param  Option<bool>  $isForPerson  whether a person wrote the message, when the caller knows it
     */
    public function __construct(public ReplyToMessage $reply, public Option $isForPerson = new None()) {}

    /**
     * Hands the message over, or puts the agent's turn on it in line, and records that the agent waits for a free place
     * when there is none. A turn with a message of a person starts before those of agents, processes and the journal.
     */
    public function handle(
        MessageHandover $handover,
        Dispatcher $jobs,
        TurnQueue $turns,
        StartRecorder $starts,
        WaitingMessageReader $waiting,
        ReplyTriggerResolver $triggers,
    ): void {
        if ($handover->handOver($this->reply)) {
            return;
        }

        if ($turns->waitsForPlace($this->reply->actorId)) {
            $starts->waitForPlace($this->reply->actorId, $this->reply->inboxId);
        }

        $isForPerson = $this->isForPerson->getOrCall(fn (): bool => $this->isUserWaiting($waiting, $triggers));

        $jobs->dispatch($this->reply->startingFirstWhen($isForPerson));
    }

    /**
     * Whether a user wrote one of the messages that wait for the agent.
     */
    private function isUserWaiting(WaitingMessageReader $waiting, ReplyTriggerResolver $triggers): bool
    {
        return $triggers->isAnyFromUser($waiting->idsFor($this->reply));
    }
}
