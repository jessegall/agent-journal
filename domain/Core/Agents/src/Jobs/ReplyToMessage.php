<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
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
    ): void {
        $turns->run($this->actorId, $this, fn () => $this->reply($inboxes, $sessions, $actors, $uploads));
    }

    /**
     * Runs the turn on the waiting messages and posts its reply once the turn completes.
     */
    private function reply(
        InboxesApi $inboxes,
        SessionRunner $sessions,
        ActorResolver $actors,
        UploadMountResolver $uploads,
    ): void {
        $actor = $actors->actorOf($this->actorId);
        $waitingIds = $inboxes->unreadMessageIdsOf($this->inboxId, $actor);

        if (! in_array($this->messageId, $waitingIds, true)) {
            return;
        }

        $messages = $this->readMessages($waitingIds, $inboxes);
        $prompt = $this->promptOf($messages, $inboxes, $uploads);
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
    private function promptOf(array $messages, InboxesApi $inboxes, UploadMountResolver $uploads): string
    {
        $texts = array_map(fn (Message $message): string => $this->textOf($message, $inboxes, $uploads), $messages);

        return implode("\n\n", $texts);
    }

    /**
     * A message as the agent reads it, after the message it answers as Markdown quote lines when it answers one.
     */
    private function textOf(Message $message, InboxesApi $inboxes, UploadMountResolver $uploads): string
    {
        $replied = $message->replies_to_message_id->map(
            fn (string $repliedId): Message => $inboxes->messageOf($this->inboxId, $repliedId),
        );

        $quote = $replied->map(self::quoteOf(...));
        $body = $message->body;
        $text = $quote->map(static fn (string $lines): string => "{$lines}\n\n{$body}")->getOrElse($body);
        $attached = $message->attachedUploads()->all();

        $attachments = array_map(
            static fn (Upload $upload): string => self::attachmentOf($upload, $uploads),
            $attached,
        );

        return implode("\n\n", [$text, ...$attachments]);
    }

    /**
     * A file given with the message as the agent reads it: a text file whole in a Markdown code block, any other by
     * its name.
     */
    private static function attachmentOf(Upload $upload, UploadMountResolver $uploads): string
    {
        $mark = '```';
        $path = $uploads->containerPathOf($upload);
        $heading = "Attached file {$upload->name}, at {$path}";

        return $upload->readableText()
            ->map(static fn (string $text): string => "{$heading}:\n{$mark}\n{$text}\n{$mark}")
            ->getOrElse("{$heading} ({$upload->mime_type}): open it from there.");
    }

    /**
     * A message's text as Markdown quote lines.
     */
    private static function quoteOf(Message $replied): string
    {
        $lines = explode("\n", $replied->body);
        $quotedLines = array_map(static fn (string $line): string => "> {$line}", $lines);

        return implode("\n", $quotedLines);
    }
}
