<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Contracts\AgentRunner;
use Domain\Core\Agents\Dto\InboxMessageNotice;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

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
        $waitingIds = $inboxes->waitingMessageIdsOf($this->inboxId, $actor);

        if (in_array($this->messageId, $waitingIds, true)) {
            $runner->deliver($this->noticeOf($inboxes, $writer, $actor));
        }
    }

    /**
     * The notice of this job's message, carrying the message as the agent reads it.
     */
    private function noticeOf(InboxesApi $inboxes, MessageTextWriter $writer, Actor $actor): InboxMessageNotice
    {
        $messages = $inboxes->messagesOf($this->inboxId, [$this->messageId]);
        $messageText = $writer->textsOf($this->inboxId, $messages, $actor);

        return InboxMessageNotice::of($this->actorId, $this->inboxId, $this->messageId, $messageText);
    }

    /**
     * Runs one turn on all messages that wait, which the agent has read once its program takes them; nothing when a turn
     * covered this job's message already.
     */
    private function reply(
        InboxesApi $inboxes,
        ActorResolver $actors,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
        Factory $queues,
    ): void {
        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $this->deliverableIdsOf($inboxes->waitingMessageIdsOf($this->inboxId, $actor));

        if (! in_array($this->messageId, $waitingIds, true)) {
            return;
        }

        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
        } catch (StartNotReady $refusal) {
            $this->tryAgain($runner, $queues, $refusal, $waitingIds);

            return;
        } catch (DomainRefusal $refusal) {
            $runner->refuse($this->inboxId, $refusal);

            $runner->keepWaiting($this->actorId, $this->inboxId, $waitingIds, $refusal);

            return;
        }

        $prompt = $this->promptOf($waitingIds, $inboxes, $writer, $actor);

        $runner->run($this->actorId, $this->inboxId, $settings, $prompt, $waitingIds);
    }

    /**
     * The waiting messages a turn may hand over: none that an earlier turn left being handed over, as the program may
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

    /**
     * What the agent is sent: every message that waits for it, oldest first.
     *
     * @param  list<string>  $waitingIds
     * @param  InboxesApi  $inboxes
     * @param  MessageTextWriter  $writer
     * @param  Actor  $actor
     * @return string
     */
    private function promptOf(array $waitingIds, InboxesApi $inboxes, MessageTextWriter $writer, Actor $actor): string
    {
        $messages = $inboxes->messagesOf($this->inboxId, $waitingIds);

        return $writer->textsOf($this->inboxId, $messages, $actor);
    }
}
