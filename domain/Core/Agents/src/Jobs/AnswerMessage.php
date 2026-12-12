<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\SessionAnswer;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\Some;

/**
 * Sends a message to the agent's program and writes its answer to the inbox as the agent. A turn that does not
 * complete writes no answer.
 */
final readonly class AnswerMessage implements ShouldQueue
{
    /**
     * The folder the agent works in inside its container: the agent image's scratch folder.
     */
    private const string WORKING_FOLDER = '/projects/scratch';

    public function __construct(public string $agentId, public string $inboxId, public string $messageId) {}

    /**
     * Answers the message in a new session of the agent.
     */
    public function handle(InboxesStore $inboxes, SessionRunner $sessions, ActorResolver $actors): void
    {
        $agent = Agent::query()->findOrFail($this->agentId);
        $actor = $actors->actorOf($agent->actor_id);
        $answer = $this->answerOf($agent, $actor, $inboxes, $sessions);

        if (! $answer->isCompleted) {
            return;
        }

        $reply = new CreateMessageData($answer->text);
        $inboxes->createAnswer($actor, $this->inboxId, $this->messageId, $reply);
    }

    /**
     * The agent's answer to the message, after it has read every message waiting for it in the inbox.
     */
    private function answerOf(Agent $agent, Actor $actor, InboxesStore $inboxes, SessionRunner $sessions): SessionAnswer
    {
        $message = $inboxes->messageOf($this->inboxId, $this->messageId);
        $this->markWaitingMessagesRead($inboxes, $actor);
        $settings = $this->settingsFor($agent);
        $prompt = $this->promptOf($message, $inboxes);

        return $sessions->ask($actor, $settings, $prompt);
    }

    /**
     * What the agent is asked: the message, after the message it answers as Markdown quote lines when it answers one.
     */
    private function promptOf(Message $message, InboxesStore $inboxes): string
    {
        $answered = $message->answers_message_id->map(
            fn (string $answeredId): Message => $inboxes->messageOf($this->inboxId, $answeredId),
        );

        $quote = $answered->map(self::quoteOf(...));
        $body = $message->body;
        $text = $quote->map(static fn (string $lines): string => "{$lines}\n\n{$body}")->getOrElse($body);
        $attachments = array_map(self::attachmentOf(...), $message->attachedUploads()->all());

        return implode("\n\n", [$text, ...$attachments]);
    }

    /**
     * A file given with the message as the agent reads it: a text file whole in a Markdown code block, any other by
     * its name.
     */
    private static function attachmentOf(Upload $upload): string
    {
        $mark = '```';

        return $upload->readableText()
            ->map(static fn (string $text): string => "Attached file {$upload->name}:\n{$mark}\n{$text}\n{$mark}")
            ->getOrElse("Attached file {$upload->name} ({$upload->mime_type}), which cannot be shown as text.");
    }

    /**
     * A message's text as Markdown quote lines.
     */
    private static function quoteOf(Message $answered): string
    {
        $lines = explode("\n", $answered->body);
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
            $inboxes->readMessage($agent, $this->inboxId, $messageId);
        }
    }

    /**
     * How the agent runs its turn: its driver, account and model, in the scratch folder, for this inbox.
     */
    private function settingsFor(Agent $agent): SessionSettings
    {
        $subject = "inbox:{$this->inboxId}";

        return new SessionSettings(
            $agent->driver,
            new Some($agent->account_id),
            $agent->model,
            new Some($agent->effort),
            self::WORKING_FOLDER,
            $subject,
        );
    }
}
