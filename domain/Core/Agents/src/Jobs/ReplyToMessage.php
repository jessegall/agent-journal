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
use PhpOption\Some;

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
     * Runs the turn on the waiting messages, which the agent has then all read, so nothing holds its tools for them. A
     * turn its folder refuses leaves them unread for the next.
     */
    private function reply(
        InboxesApi $inboxes,
        ActorResolver $actors,
        MessageTextWriter $writer,
        InboxTurnRunner $runner,
    ): void {
        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $inboxes->unreadMessageIdsOf($this->inboxId, $actor);

        if (! in_array($this->messageId, $waitingIds, true)) {
            return;
        }

        foreach ($runner->settingsOf($this->actorId, $this->inboxId) as $settings) {
            $inboxes->read($this->inboxId);

            $prompt = $this->promptOf($waitingIds, $inboxes, $writer);
            $newestId = $waitingIds[array_key_last($waitingIds)];

            $runner->run($this->actorId, $this->inboxId, $settings, $prompt, new Some($newestId));
        }
    }

    /**
     * What the agent is asked: the message and the waiting ones after it, oldest first.
     *
     * @param  list<string>  $waitingIds
     * @param  InboxesApi  $inboxes
     * @param  MessageTextWriter  $writer
     * @return string
     */
    private function promptOf(array $waitingIds, InboxesApi $inboxes, MessageTextWriter $writer): string
    {
        $ids = array_filter($waitingIds, $this->belongsToTurn(...));
        $messages = array_map(fn (string $id): Message => $inboxes->messageOf($this->inboxId, $id), $ids);
        $texts = array_map($writer->textOf(...), $messages);

        return implode("\n\n", $texts);
    }

    /**
     * Whether the turn is about the waiting message: its own, or one written after it.
     */
    private function belongsToTurn(string $messageId): bool
    {
        return $messageId >= $this->messageId;
    }
}
