<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Concerns\StartsFirstForPerson;
use App\Engine\Sessions\Contracts\AgentTurn;
use App\Engine\Sessions\Contracts\TurnForPerson;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Contracts\InboxTurn;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WaitingMessageReader;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Agents\Turns\MessageHandover;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;
use Override;
use Throwable;

/**
 * An agent's turn on the messages that wait for it in an inbox, or on one it read and still owes an answer, with its reply
 * to the newest of them. One whose worker was gone before the agent took its message runs again, as it does nothing once
 * the message was taken.
 */
#[Connection(TurnQueue::CONNECTION), Tries(3)]
final class ReplyToMessage implements AgentTurn, InboxTurn, Job, ShouldQueue, TurnForPerson
{
    use StartsFirstForPerson;

    /**
     * How soon a start that began to wait is tried once more, as what it waits for may be ready since just before.
     */
    private const int RETRY_SECONDS = 5;

    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  int  $attempt  how many tries went before this one
     * @param  bool  $isEarly  whether it runs as soon as something was ready, between two tries that go on by themselves
     * @param  bool  $isOwed  whether the agent read the message without the answer it needs, so it gets it once more
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly int $attempt = 0,
        public readonly bool $isEarly = false,
        public readonly bool $isOwed = false,
    ) {}

    /**
     * Runs the agent's turn once it has no other; nothing when the agent read the message in an earlier turn, whose
     * reply covered it, or when it was deleted. An agent that runs in a place of its own gets the message there
     * instead.
     */
    public function handle(
        WaitingMessageReader $waiting,
        MessageHandover $handover,
        ActorResolver $actors,
        TurnQueue $turns,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
        Factory $queues,
    ): void {
        // The agent may have opened a terminal since this was put in line.
        if ($handover->handOver($this)) {
            return;
        }

        $turns->run($this->actorId, $this, fn () => $this->reply($waiting, $actors, $writer, $runner, $queues));
    }

    /**
     * Runs one turn on all messages that wait, which the agent has read once its driver takes them; nothing when a turn
     * covered this job's message already, when it stopped waiting while the settings were made, or for a further try of a
     * start that failed meanwhile. Why it could not start stands in the chat.
     */
    private function reply(
        WaitingMessageReader $waiting,
        ActorResolver $actors,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
        Factory $queues,
    ): void {
        if ($this->isAgentGone()) {
            return;
        }

        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $waiting->idsFor($this);

        if (! in_array($this->messageId, $waitingIds, true)) {
            $this->leaveOthersWaiting($runner, $queues, $waitingIds);

            return;
        }

        if ($this->isRepeated() && $runner->hasFailedStart($this->actorId, $this->inboxId)) {
            return;
        }

        try {
            if (! $this->isRepeated()) {
                $runner->prepareAgain($this->actorId);
            }

            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
            $takenIds = $waiting->idsFor($this);

            if (! in_array($this->messageId, $takenIds, true)) {
                $this->leaveOthersWaiting($runner, $queues, $takenIds);

                return;
            }

            $written = $writer->textsOf($this->inboxId, $takenIds, $actor);

            $runner->run($this->actorId, $this->inboxId, $settings, $written->text, $written->versions);
        } catch (StartNotReady $refusal) {
            $this->tryAgain($runner, $queues, $refusal, $waitingIds);
        } catch (DomainRefusal $refusal) {
            $this->giveUp($runner, $refusal, $waiting->idsFor($this));
        } catch (Throwable $error) {
            report($error);

            $this->giveUp($runner, AgentRefused::turnBroken(), $waiting->idsFor($this));
        }
    }

    /**
     * Shows in the chat why the turn could not start, with the messages the agent did not take waiting for Resume, or why
     * it stopped once the agent had them all.
     *
     * @param  InboxTurnRunner  $runner
     * @param  DomainRefusal  $refusal
     * @param  list<string>  $untakenIds
     * @return void
     */
    private function giveUp(InboxTurnRunner $runner, DomainRefusal $refusal, array $untakenIds): void
    {
        if ($untakenIds === []) {
            $runner->refuse($this->actorId, $this->inboxId, $refusal);

            return;
        }

        $failure = StartFailureData::ofRefusal($refusal);

        $runner->keepWaiting($this->actorId, $this->inboxId, $untakenIds, $failure);
    }

    /**
     * Ends the agent's start once no message waits for it, such as when the last one was taken back. Do others still wait
     * at a later try, then the oldest of them takes that try over, as only the oldest looks whether a wait took too long.
     *
     * @param  InboxTurnRunner  $runner
     * @param  Factory  $queues
     * @param  list<string>  $waitingIds
     * @return void
     */
    private function leaveOthersWaiting(InboxTurnRunner $runner, Factory $queues, array $waitingIds): void
    {
        if ($waitingIds === []) {
            $runner->leaveStart($this->actorId, $this->inboxId);

            return;
        }

        if ($this->attempt > 0) {
            $next = clone ($this, ['messageId' => $waitingIds[0]]);

            $queues->connection(TurnQueue::CONNECTION)->push($next);
        }
    }

    /**
     * Whether another try went before this one.
     */
    private function isRepeated(): bool
    {
        return $this->attempt > 0 || $this->isEarly;
    }

    /**
     * Has the turn wait for the event that says its start can go on, or gives up once that took too long.
     *
     * @param  InboxTurnRunner  $runner
     * @param  Factory  $queues
     * @param  StartNotReady  $refusal
     * @param  list<string>  $waitingIds
     * @return void
     */
    private function tryAgain(InboxTurnRunner $runner, Factory $queues, StartNotReady $refusal, array $waitingIds): void
    {
        $waited = $runner->secondsWaited($this->actorId, $this->inboxId, $refusal->step());
        $left = $refusal->secondsUntilReady()->map(static fn (int $limit): int => $limit - $waited->getOrElse(0));

        if ($left->filter(static fn (int $seconds): bool => $seconds < 1)->isDefined()) {
            $this->giveUp($runner, $refusal, $waitingIds);

            return;
        }

        $runner->waitFor($this->actorId, $this->inboxId, $refusal);

        foreach ($this->secondsToNextTry($waitingIds, $waited, $left) as $seconds) {
            // Not early any more: a start that begins another wait needs a try at the limit of that wait too.
            $next = clone ($this, [
                'attempt' => $this->attempt + 1,
                'isEarly' => false,
            ]);

            $queues->connection(TurnQueue::CONNECTION)->later($seconds, $next);
        }
    }

    /**
     * How long the next try waits: a moment once the start began to wait, and then for the oldest message alone what is
     * left until it gives up. None for a wait without an end.
     *
     * @param  list<string>  $waitingIds
     * @param  Option<int>  $waited
     * @param  Option<int>  $left
     * @return Option<int>
     */
    private function secondsToNextTry(
        array $waitingIds,
        Option $waited = new None(),
        Option $left = new None(),
    ): Option {
        if ($waited->isEmpty()) {
            return new Some(self::RETRY_SECONDS);
        }

        return $left->filter(fn (): bool => $this->isOldestOf($waitingIds) && ! $this->isEarly);
    }

    /**
     * Whether the job is for the oldest of the messages that wait.
     *
     * @param  list<string>  $waitingIds
     * @return bool
     */
    private function isOldestOf(array $waitingIds): bool
    {
        return array_first($waitingIds) === $this->messageId;
    }

    /**
     * Whether the agent was deleted since the job was made.
     */
    private function isAgentGone(): bool
    {
        return Agent::query()->forActorId($this->actorId)->doesntExist();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function turnActorId(): Option
    {
        return new Some($this->actorId);
    }
}
