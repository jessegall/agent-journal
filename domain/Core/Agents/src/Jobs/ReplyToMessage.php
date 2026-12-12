<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\SessionReply;
use App\Engine\Sessions\SessionRunner;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends a message to the agent's program and writes its answer to the inbox as the agent. A turn that does not
 * complete writes no answer.
 */
final readonly class ReplyToMessage implements ShouldQueue
{
    public function __construct(public string $agentId, public string $inboxId, public string $messageId) {}

    /**
     * Answers the message as the agent, in a new session of it.
     */
    public function handle(
        InboxesStore $inboxes,
        SessionRunner $sessions,
        ActorResolver $actors,
        UploadMountResolver $uploads,
        CurrentActor $current,
    ): void {
        $agent = Agent::query()->findOrFail($this->agentId);
        $actor = $actors->actorOf($agent->actor_id);

        $current->actingAs(
            $agent->actor_id,
            fn () => $this->replyAs($agent, $actor, $inboxes, $sessions, $uploads),
        );
    }

    /**
     * Runs the agent's turn on the message and posts its answer once the turn completes.
     */
    private function replyAs(
        Agent $agent,
        Actor $actor,
        InboxesStore $inboxes,
        SessionRunner $sessions,
        UploadMountResolver $uploads,
    ): void {
        $sessionReply = $this->replyOf($agent, $actor, $inboxes, $sessions, $uploads);

        if (! $sessionReply->isCompleted) {
            return;
        }

        $reply = CreateMessageData::from(['body' => $sessionReply->text]);
        $inboxes->createReply($this->inboxId, $this->messageId, $reply);
    }

    /**
     * The agent's answer to the message, after it has read every message waiting for it in the inbox.
     */
    private function replyOf(
        Agent $agent,
        Actor $actor,
        InboxesStore $inboxes,
        SessionRunner $sessions,
        UploadMountResolver $uploads,
    ): SessionReply {
        $message = $inboxes->messageOf($this->inboxId, $this->messageId);
        $this->markWaitingMessagesRead($inboxes, $actor);
        $mounts = $uploads->mountsFor($actor);
        $settings = $agent->sessionSettingsFor($this->inboxId, $mounts);
        $prompt = $this->promptOf($message, $inboxes, $uploads);

        return $sessions->request($actor, $settings, $prompt);
    }

    /**
     * What the agent is asked: the message, after the message it answers as Markdown quote lines when it answers one.
     */
    private function promptOf(Message $message, InboxesStore $inboxes, UploadMountResolver $uploads): string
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

    /**
     * Records the agent as a reader of every message waiting for it in the inbox: the prompt and any before it, which
     * its turn answers, so nothing holds its tools for them.
     */
    private function markWaitingMessagesRead(InboxesStore $inboxes, Actor $agent): void
    {
        foreach ($inboxes->unreadMessageIdsOf($this->inboxId, $agent) as $messageId) {
            $inboxes->readMessage($this->inboxId, $messageId);
        }
    }
}
