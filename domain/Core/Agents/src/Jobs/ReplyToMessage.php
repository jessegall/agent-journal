<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\AgentRunnerResolver;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Dtos\InboxMessageNotice;
use Domain\Core\Agents\InboxTurnRunner;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

/**
 * An agent's turn on the messages that wait for it in an inbox, with its reply to the newest of them.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class ReplyToMessage implements ShouldQueue
{
    public function __construct(public string $actorId, public string $inboxId, public string $messageId) {}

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
    ): void {
        foreach ($runners->claimingRunnerOf($this->actorId) as $claimingRunner) {
            $claimingRunner->deliver(InboxMessageNotice::of($this->actorId, $this->inboxId, $this->messageId));

            return;
        }

        $turns->run($this->actorId, $this, fn () => $this->reply($inboxes, $actors, $writer, $runner));
    }

    /**
     * Runs one turn on all messages that wait, which the agent has read once its program takes them. The message of this job
     * only tells whether a turn covered it already. A turn its folder refuses leaves them unread for the next.
     */
    private function reply(
        InboxesApi $inboxes,
        ActorResolver $actors,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
    ): void {
        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $inboxes->waitingMessageIdsOf($this->inboxId, $actor);

        if (! in_array($this->messageId, $waitingIds, true)) {
            return;
        }

        foreach ($runner->settingsOf($this->actorId, $this->inboxId) as $settings) {
            $prompt = $this->promptOf($waitingIds, $inboxes, $writer);

            $runner->run($this->actorId, $this->inboxId, $settings, $prompt, $waitingIds);
        }
    }

    /**
     * What the agent is asked: every message that waits for it, oldest first.
     *
     * @param  list<string>  $waitingIds
     * @param  InboxesApi  $inboxes
     * @param  MessageTextWriter  $writer
     * @return string
     */
    private function promptOf(array $waitingIds, InboxesApi $inboxes, MessageTextWriter $writer): string
    {
        $messages = array_map(fn (string $id): Message => $inboxes->messageOf($this->inboxId, $id), $waitingIds);
        $texts = array_map($writer->textOf(...), $messages);

        return implode("\n\n", $texts);
    }
}
