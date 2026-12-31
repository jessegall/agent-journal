<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Concerns\StartsFirstForPerson;
use App\Engine\Sessions\Contracts\AgentTurn;
use App\Engine\Sessions\Contracts\TurnForPerson;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\TurnInInbox;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;
use Override;

/**
 * A turn that no provider answered, made again half a minute later. It holds no place in between.
 */
#[Connection(TurnQueue::CONNECTION), Tries(3)]
final class TryTurnAgain implements AgentTurn, BusMessage, ShouldQueue, TurnForPerson
{
    use Queueable;
    use StartsFirstForPerson;

    /**
     * How long after a try the next one comes, in seconds.
     */
    public const int SECONDS_BETWEEN = 30;

    public function __construct(public readonly TurnInInbox $turn) {}

    /**
     * Runs the turn once the agent has no other; nothing for an agent that was deleted since.
     */
    public function handle(
        TurnQueue $turns,
        InboxTurnRunner $runner,
        AgentRunnerResolver $runners,
        MessageTextWriter $writer,
        ActorResolver $actors,
        Factory $queues,
    ): void {
        $turns->run($this->turn->actorId, $this, function () use ($runner, $runners, $writer, $actors, $queues): void {
            if (Agent::query()->forActorId($this->turn->actorId)->doesntExist()) {
                return;
            }

            // An agent that got a place of its own meanwhile takes its messages there.
            if ($runners->claimingRunnerOf($this->turn->actorId)->isDefined()) {
                $this->handOver($queues);

                return;
            }

            $this->run($runner, $writer, $actors, $queues);
        });
    }

    /**
     * Runs the turn on its messages as they are now, or on its prompt when it holds none.
     */
    private function run(
        InboxTurnRunner $runner,
        MessageTextWriter $writer,
        ActorResolver $actors,
        Factory $queues,
    ): void {
        $turn = $this->turn;

        try {
            $settings = $runner->settingsOf($turn->actorId, $turn->inboxId);

            if ($turn->messageIds === []) {
                $runner->run($turn->actorId, $turn->inboxId, $settings, $turn->prompt, [], isAgain: true);

                return;
            }

            $written = $writer->textsOf($turn->inboxId, $turn->messageIds, $actors->actorOf($turn->actorId));

            if ($written->versions === []) {
                $runner->leaveStart($turn->actorId, $turn->inboxId);

                return;
            }

            $runner->run($turn->actorId, $turn->inboxId, $settings, $written->text, $written->versions, isAgain: true);
        } catch (CommandsStillRunning|StartNotReady) {
            $queues->connection(TurnQueue::CONNECTION)->later(self::SECONDS_BETWEEN, $this);
        } catch (DomainRefusal $refusal) {
            $this->giveUp($runner, $refusal);
        }
    }

    /**
     * Puts each message of the turn in line for the place the agent works in now.
     */
    private function handOver(Factory $queues): void
    {
        foreach ($this->turn->messageIds as $messageId) {
            $reply = new ReplyToMessage($this->turn->actorId, $this->turn->inboxId, $messageId, isOwed: true);

            $queues->connection(TurnQueue::CONNECTION)->push($reply->startingFirstWhen($this->isForPerson));
        }
    }

    /**
     * Shows in the chat why the turn cannot start, with its messages waiting for Resume.
     */
    private function giveUp(InboxTurnRunner $runner, DomainRefusal $refusal): void
    {
        $turn = $this->turn;

        if ($turn->messageIds === []) {
            $runner->refuse($turn->actorId, $turn->inboxId, $refusal);

            return;
        }

        $failure = StartFailureData::ofRefusal($refusal);

        $runner->keepWaiting($turn->actorId, $turn->inboxId, $turn->messageIds, $failure);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function turnActorId(): Option
    {
        return new Some($this->turn->actorId);
    }
}
