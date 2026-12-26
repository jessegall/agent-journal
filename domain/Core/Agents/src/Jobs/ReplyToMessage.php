<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\InboxMessageNotice;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * An agent's turn on the messages that wait for it in an inbox, or on one it read and still owes an answer, with its reply
 * to the newest of them. One whose worker was gone before the agent took its message runs again, as it does nothing once
 * the message was taken.
 */
#[Connection(TurnQueue::CONNECTION), Tries(3)]
final readonly class ReplyToMessage implements Job, ShouldQueue
{
    /**
     * The seconds between two tries of a reply refused for a while, for the first tries.
     */
    private const int RETRY_SECONDS = 5;

    /**
     * How many tries follow each other that soon, a minute in all.
     */
    private const int SOON_ATTEMPTS = 12;

    /**
     * The seconds between two tries after those.
     */
    private const int LATER_RETRY_SECONDS = 20;

    /**
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  int  $attempt  how many tries went before this one
     * @param  bool  $isEarly  whether it runs as soon as something was ready, between two tries that go on by themselves
     * @param  bool  $isOwed  whether the agent read the message without the answer it needs, so it gets it once more
     */
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $messageId,
        public int $attempt = 0,
        public bool $isEarly = false,
        public bool $isOwed = false,
    ) {}

    /**
     * Runs the agent's turn once it has no other; nothing when the agent read the message in an earlier turn, whose
     * reply covered it, or when it was deleted. An agent that runs in a place of its own gets the message there
     * instead.
     */
    public function handle(
        InboxesApi $inboxes,
        ActorResolver $actors,
        TurnQueue $turns,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
        AgentRunnerResolver $runners,
        Factory $queues,
    ): void {
        if ($this->isAgentGone()) {
            return;
        }

        foreach ($runners->claimingRunnerOf($this->actorId) as $claimingRunner) {
            $this->deliverWaiting($claimingRunner, $inboxes, $actors, $writer);

            return;
        }

        $turns->run($this->actorId, $this, fn () => $this->reply($inboxes, $actors, $writer, $runner, $queues));
    }

    /**
     * Hands the message to the runner that claims the agent, while it still waits for the agent.
     */
    private function deliverWaiting(
        AgentRunner $runner,
        InboxesApi $inboxes,
        ActorResolver $actors,
        MessageTextWriter $writer,
    ): void {
        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $this->waitingIds($inboxes, $actor);

        if (in_array($this->messageId, $waitingIds, true)) {
            $written = $writer->textsOf($this->inboxId, [$this->messageId], $actor);

            foreach ($written->versions as $messageId => $version) {
                $runner->deliver(
                    InboxMessageNotice::of($this->actorId, $this->inboxId, $messageId, $written->text, $version),
                );
            }
        }
    }

    /**
     * The messages that wait for the agent in the inbox and may be handed over, the oldest first.
     *
     * @param  InboxesApi  $inboxes
     * @param  Actor  $actor
     * @return list<string>
     */
    private function waitingIds(InboxesApi $inboxes, Actor $actor): array
    {
        $filters = MessageFilters::inInbox($this->inboxId)->waitingFor($actor);

        $waitingIds = $inboxes->findMessages($filters, new Ids());

        if ($this->isStillOwed($inboxes, $actor)) {
            $waitingIds = array_values(array_unique([$this->messageId, ...$waitingIds]));
        }

        return $this->deliverableIdsOf($waitingIds);
    }

    /**
     * Whether the agent read the message and wrote no answer to it since; not for one that was deleted.
     */
    private function isStillOwed(InboxesApi $inboxes, Actor $actor): bool
    {
        $filters = MessageFilters::inInbox($this->inboxId);

        return $this->isOwed
            && $inboxes->messageExists($filters->only($this->messageId))
            && ! $inboxes->messageExists($filters->answering($this->messageId)->writtenBy($actor));
    }

    /**
     * Runs one turn on all messages that wait, which the agent has read once its driver takes them; nothing when a turn
     * covered this job's message already, when it stopped waiting while the settings were made, or for a further try of a
     * start that failed meanwhile. Why it could not start stands in the chat.
     */
    private function reply(
        InboxesApi $inboxes,
        ActorResolver $actors,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
        Factory $queues,
    ): void {
        if ($this->isAgentGone()) {
            return;
        }

        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $this->waitingIds($inboxes, $actor);

        if (! in_array($this->messageId, $waitingIds, true)) {
            $this->leaveWhenNothingWaits($runner, $waitingIds);

            return;
        }

        if ($this->isRepeated() && $runner->hasFailedStart($this->actorId, $this->inboxId)) {
            return;
        }

        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
            $takenIds = $this->waitingIds($inboxes, $actor);

            if (! in_array($this->messageId, $takenIds, true)) {
                $this->leaveWhenNothingWaits($runner, $takenIds);

                return;
            }

            $written = $writer->textsOf($this->inboxId, $takenIds, $actor);

            $runner->run($this->actorId, $this->inboxId, $settings, $written->text, $written->versions);
        } catch (StartNotReady $refusal) {
            $this->tryAgain($runner, $queues, $refusal, $waitingIds);
        } catch (DomainRefusal $refusal) {
            $this->giveUp($runner, $refusal, $this->waitingIds($inboxes, $actor));
        } catch (Throwable $error) {
            report($error);

            $this->giveUp($runner, AgentRefused::turnBroken(), $this->waitingIds($inboxes, $actor));
        }
    }

    /**
     * The waiting messages a turn may hand over: none that an earlier turn left being handed over, as the driver may
     * have taken them already.
     *
     * @param  list<string>  $waitingIds
     * @return list<string>
     */
    private function deliverableIdsOf(array $waitingIds): array
    {
        $uncertain = TurnDelivery::query()
            ->forActorId($this->actorId)
            ->inInbox($this->inboxId)
            ->sending()
            ->containingAny($waitingIds)
            ->pluck('message_ids')
            ->flatten()
            ->all();

        return array_values(array_diff($waitingIds, $uncertain));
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
     * Ends the agent's start once no message waits for it, such as when the last one was taken back.
     *
     * @param  InboxTurnRunner  $runner
     * @param  list<string>  $waitingIds
     * @return void
     */
    private function leaveWhenNothingWaits(InboxTurnRunner $runner, array $waitingIds): void
    {
        if ($waitingIds === []) {
            $runner->leaveStart($this->actorId, $this->inboxId);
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
     * Tries the turn again while its start waits. A start that depends on an event gets one check in case the event
     * arrived before the wait was recorded.
     *
     * @param  InboxTurnRunner  $runner
     * @param  Factory  $queues
     * @param  StartNotReady  $refusal
     * @param  list<string>  $waitingIds
     * @return void
     */
    private function tryAgain(InboxTurnRunner $runner, Factory $queues, StartNotReady $refusal, array $waitingIds): void
    {
        $wait = $refusal->secondsUntilReady();
        $elapsed = $this->secondsWaited();

        if ($wait->filter(static fn (int $limit): bool => $elapsed >= $limit)->isDefined()) {
            $this->giveUp($runner, $refusal, $waitingIds);

            return;
        }

        $runner->waitFor($this->actorId, $this->inboxId, $refusal);

        if (! $this->isEarly && ($wait->isDefined() || $this->attempt === 0)) {
            $queues->connection(TurnQueue::CONNECTION)->later($this->secondsToNextTry(), $this->nextAttempt());
        }
    }

    /**
     * How long the reply was tried again by now.
     */
    private function secondsWaited(): int
    {
        $soon = min($this->attempt, self::SOON_ATTEMPTS);
        $later = $this->attempt - $soon;

        return $soon * self::RETRY_SECONDS + $later * self::LATER_RETRY_SECONDS;
    }

    /**
     * How long the next try waits.
     */
    private function secondsToNextTry(): int
    {
        if ($this->attempt < self::SOON_ATTEMPTS) {
            return self::RETRY_SECONDS;
        }

        return self::LATER_RETRY_SECONDS;
    }

    /**
     * The same reply, tried once more.
     */
    private function nextAttempt(): self
    {
        return clone ($this, ['attempt' => $this->attempt + 1]);
    }

    /**
     * Whether the agent was deleted since the job was made.
     */
    private function isAgentGone(): bool
    {
        return Agent::query()->forActorId($this->actorId)->doesntExist();
    }
}
