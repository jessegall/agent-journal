<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Data\CreateMessageData;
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
     * reply covered it.
     */
    public function handle(
        InboxesApi $inboxes,
        SessionRunner $sessions,
        ActorResolver $actors,
        UploadMountResolver $uploads,
        TurnQueue $turns,
        MessageTextWriter $writer,
    ): void {
        $turns->run($this->actorId, $this, fn () => $this->reply($inboxes, $sessions, $actors, $uploads, $writer));
    }

    /**
     * Runs the turn on the waiting messages and posts its reply once the turn completes.
     */
    private function reply(
        InboxesApi $inboxes,
        SessionRunner $sessions,
        ActorResolver $actors,
        UploadMountResolver $uploads,
        MessageTextWriter $writer,
    ): void {
        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $inboxes->unreadMessageIdsOf($this->inboxId, $actor);

        if (! in_array($this->messageId, $waitingIds, true)) {
            return;
        }

        $messages = $this->readMessages($waitingIds, $inboxes);
        $prompt = $this->promptOf($messages, $writer);
        $agent = Agent::query()->ofActorIds([$this->actorId])->firstOrFail();
        $settings = $agent->sessionSettingsFor($this->inboxId, $uploads->mountsFor($actor));
        $sessionReply = $sessions->request($actor, $settings, $prompt);

        if (! $sessionReply->isCompleted) {
            return;
        }

        $data = CreateMessageData::from(['body' => $sessionReply->text]);
        $inboxes->createReply($this->inboxId, $waitingIds[array_key_last($waitingIds)], $data);
    }

    /**
     * The message and the waiting ones after it, oldest first. The agent is recorded as the reader of every waiting
     * message, also of those from before it joined the inbox, so nothing holds its tools for them.
     *
     * @param  list<string>  $messageIds
     * @return list<Message>
     */
    private function readMessages(array $messageIds, InboxesApi $inboxes): array
    {
        $messages = [];

        foreach ($messageIds as $messageId) {
            $inboxes->readMessage($this->inboxId, $messageId);

            if ($this->belongsToTurn($messageId)) {
                $messages[] = $inboxes->messageOf($this->inboxId, $messageId);
            }
        }

        return $messages;
    }

    /**
     * Whether the turn is about the waiting message: its own, or one written after it.
     */
    private function belongsToTurn(string $messageId): bool
    {
        return $messageId >= $this->messageId;
    }

    /**
     * What the agent is asked: each message, oldest first.
     *
     * @param  list<Message>  $messages
     * @return string
     */
    private function promptOf(array $messages, MessageTextWriter $writer): string
    {
        $texts = array_map($writer->textOf(...), $messages);

        return implode("\n\n", $texts);
    }
}
