<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Concerns;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\AttentionOrigin;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Support\EditorInbox;
use App\Messages\Models\Message;
use App\Messages\Models\Upload;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Sessions\Commands\QueueTurnDispatch\QueueTurnDispatchCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Events\TurnWorkArrived;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Asks an agent to take up work: a running session's turn state keeps it until a turn answers it, and an ended one is
 * started again. The class using it takes an AgentTextRenderer named texts and an EditorInboxReader named editors.
 *
 * @deprecated
 */
trait RequestsTurns
{
    /**
     * What asks the actor for its turn: the fact a running session listens to, or the dispatch that starts the turn of
     * an ended session; none when the actor works in no session or has none to resume.
     *
     * @return Option<TurnWorkArrived|QueueTurnDispatchCommand>
     */
    private function requestTurnOf(ActorReference $actor, AttentionOrigin $origin): Option
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($actor)) {
            return None::create();
        }

        $resumable = $this->resumableSessionOf($actor->id);

        if ($resumable->isEmpty()) {
            return None::create();
        }

        $session = $resumable->get();
        $prompt = $this->attentionPromptFor($session, $origin);
        $key = $origin->keyFor($actor);
        $replyInbox = $this->replyInboxOf($session, $origin);

        if ($session->isTakingTurns()) {
            return new Some(new TurnWorkArrived($actor->id, $session->id, $key, $prompt, $replyInbox));
        }

        $request = TurnRequest::forSession($session, $prompt, [$key], $replyInbox);

        return new Some(new QueueTurnDispatchCommand($request));
    }

    /**
     * The inbox of the message the agent's attention is asked for, where its answer goes; none for other origins.
     */
    private function replyInboxOf(AgentSession $session, AttentionOrigin $origin): string|null
    {
        if ($origin->type !== AttentionOrigin::MESSAGE) {
            return null;
        }

        $message = $session->agent->getInboxMessage($origin->id);

        return $message->inbox_id;
    }

    private function attentionPromptFor(AgentSession $session, AttentionOrigin $origin): string
    {
        if ($origin->type !== AttentionOrigin::MESSAGE) {
            return $this->texts->render('core.messages.attention');
        }

        if ($session->terminal_name !== null) {
            $message = $session->agent->getInboxMessage($origin->id);
            $text = AgentText::of('core.messages.terminal_prompt', ['body' => $message->body]);

            return $this->texts->render($text);
        }

        $message = $session->agent->getInboxMessage($origin->id);
        $editor = $session->agent->editor_inbox;
        $isEditorMessage = $editor->isDefined() && $this->isForEditorInbox($editor->get(), $message);

        if ($isEditorMessage) {
            return $this->texts->render($this->editors->promptFor($editor->get(), $message));
        }

        return $this->texts->render($this->numberedPromptOf($message));
    }

    /**
     * The whole numbered message a turn starts with, read for the agent once the driver accepts it: the journal's tag
     * with the inbox's canonical uppercase id, the body, the message id, and the message it replies to and its
     * attachments when it has them.
     */
    private function numberedPromptOf(Message $message): AgentText
    {
        $inbox = strtoupper($message->inbox_id);
        $reply = $this->replyLineOf($message);
        $attachments = $this->attachmentLineOf($message);

        return AgentText::of('core.messages.numbered_prompt', [
            'inbox' => $inbox,
            'number' => $message->number,
            'body' => $message->body,
            'message' => $message->id,
            'reply' => $reply,
            'attachments' => $attachments,
        ]);
    }

    private function replyLineOf(Message $message): AgentText|string
    {
        if ($message->target === null) {
            return '';
        }

        return AgentText::of('core.messages.numbered_prompt_reply', ['target' => $message->target->number]);
    }

    private function attachmentLineOf(Message $message): AgentText|string
    {
        if ($message->uploads->isEmpty()) {
            return '';
        }

        $names = $message->uploads->map(static fn (Upload $upload) => "{$upload->name} ({$upload->mime_type})");

        return AgentText::of('core.messages.numbered_prompt_attachments', ['names' => $names->implode(', ')]);
    }

    /**
     * The agent's running session, or its last one when it is not retired, so a new one can start like it; an agent
     * that never ran has none.
     *
     * @return Option<AgentSession>
     */
    private function resumableSessionOf(string $agentId): Option
    {
        $awake = AgentResolver::option($agentId)->resolve()->filterNot($this->isRetiredAgent(...));

        return $awake->flatMap($this->liveOrLatestSessionOf(...));
    }

    private function isRetiredAgent(Agent $agent): bool
    {
        return $agent->isRetired();
    }

    /**
     * @return Option<AgentSession>
     */
    private function liveOrLatestSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession ?? $agent->latestSession);
    }

    private function isForEditorInbox(EditorInbox $editor, Message $message): bool
    {
        return $editor->inboxId === $message->inbox_id;
    }
}
