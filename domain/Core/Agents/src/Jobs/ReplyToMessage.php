<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Dto\InboxMessageNotice;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Messages\MessageTextWriter;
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
 * An agent's turn on the messages that wait for it in an inbox, with its reply to the newest of them.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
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

    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $messageId,
        public int $attempt = 0,
    ) {}

    /**
     * Runs the agent's turn once it has no other; nothing when the agent read the message in an earlier turn, whose
     * reply covered it. An agent that runs in a place of its own gets the message there instead.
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

        $waitingIds = $inboxes->messageHeaders($filters)->keys()->values()->all();

        return $this->deliverableIdsOf($waitingIds);
    }

    /**
     * Runs one turn on all messages that wait, which the agent has read once its driver takes them; nothing when a turn
     * covered this job's message already, or when it stopped waiting while the settings were made. Why it could not start
     * stands in the chat.
     */
    private function reply(
        InboxesApi $inboxes,
        ActorResolver $actors,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
        Factory $queues,
    ): void {
        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $this->waitingIds($inboxes, $actor);

        if (! in_array($this->messageId, $waitingIds, true)) {
            return;
        }

        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
            $takenIds = $this->waitingIds($inboxes, $actor);

            if (! in_array($this->messageId, $takenIds, true)) {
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
     * Writes in the chat why the turn stopped, and keeps the messages the agent did not take waiting for Resume.
     *
     * @param  InboxTurnRunner  $runner
     * @param  DomainRefusal  $refusal
     * @param  list<string>  $untakenIds
     * @return void
     */
    private function giveUp(InboxTurnRunner $runner, DomainRefusal $refusal, array $untakenIds): void
    {
        $runner->refuse($this->inboxId, $refusal);

        if ($untakenIds !== []) {
            $runner->keepWaiting($this->actorId, $this->inboxId, $untakenIds, $refusal);
        }
    }

    /**
     * Tries the turn again a little later while its folder or its image is still being made, the agent's bar showing it
     * starting; once that takes too long, the messages wait for Resume.
     *
     * @param  InboxTurnRunner  $runner
     * @param  Factory  $queues
     * @param  StartNotReady  $refusal
     * @param  list<string>  $waitingIds
     * @return void
     */
    private function tryAgain(InboxTurnRunner $runner, Factory $queues, StartNotReady $refusal, array $waitingIds): void
    {
        if ($this->secondsWaited() >= $refusal->secondsUntilReady()) {
            $runner->keepWaiting($this->actorId, $this->inboxId, $waitingIds, $refusal);

            return;
        }

        $queues->connection(TurnQueue::CONNECTION)->later($this->secondsToNextTry(), $this->nextAttempt());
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
}
