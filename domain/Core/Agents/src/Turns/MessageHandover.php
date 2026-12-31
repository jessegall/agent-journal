<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Dto\InboxMessageNotice;
use Domain\Core\Agents\Events\AgentWorkArrived;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageRoom;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\WaitingMessageReader;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Hands a message to an agent that runs in a place of its own, such as a terminal, where no turn has to start for it.
 */
final readonly class MessageHandover
{
    public function __construct(
        private AgentRunnerResolver $runners,
        private WaitingMessageReader $waiting,
        private MessageTextWriter $writer,
        private ActorResolver $actors,
        private Dispatcher $events,
    ) {}

    /**
     * Hands the message over while it still waits, and gives whether that is all; an agent without a place of its own
     * still needs a turn. One that was deleted gets nothing.
     */
    public function handOver(ReplyToMessage $reply): bool
    {
        if (Agent::query()->forActorId($reply->actorId)->doesntExist()) {
            return true;
        }

        foreach ($this->runners->claimingRunnerOf($reply->actorId) as $claimingRunner) {
            if ($this->waiting->isWaiting($reply)) {
                $this->deliver($reply, $claimingRunner);
            }

            return true;
        }

        return false;
    }

    /**
     * Gives the words of the message to the place the agent runs in, as much of them as the answer of a hook holds.
     */
    private function deliver(ReplyToMessage $reply, AgentRunner $runner): void
    {
        $actor = $this->actors->actorOf($reply->actorId);
        $room = new Some(new MessageRoom());
        $written = $this->writer->textsOf($reply->inboxId, [$reply->messageId], $actor, $room);

        foreach ($written->versions as $messageId => $version) {
            $notice = InboxMessageNotice::of(
                $reply->actorId,
                $reply->inboxId,
                $messageId,
                $written->text,
                $version,
                $written->writerIds[$messageId],
            );

            $this->events->dispatch(AgentWorkArrived::ofNotice($notice));

            $runner->deliver($notice);
        }
    }
}
