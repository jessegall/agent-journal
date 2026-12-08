<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\ActorReference;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Support\ClosingWordsAdmission;
use App\Agents\Support\EditorInbox;
use App\Messages\Models\Message;
use App\Models\Support\JournalBuilder;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/** Uses no inbox when script editing is unavailable. */
final readonly class NoEditorInboxReader implements EditorInboxReader
{
    public function currentFor(string $agentId): EditorInbox|null
    {
        return null;
    }

    public function promptFor(EditorInbox $editor, Message $message): AgentText
    {
        return AgentText::of('core.messages.attention');
    }

    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorInbox|null
    {
        return null;
    }

    public function admitPost(string $inboxId, ActorReference $sender, int|null $saveVersion = null): Closure|null
    {
        return null;
    }

    public function admitClosingWords(string $inboxId, Agent $agent): ClosingWordsAdmission
    {
        return new ClosingWordsAdmission(true);
    }

    public function isPrivateInbox(string $inboxId): bool
    {
        return false;
    }

    /** @param JournalBuilder<Message> $messages */
    public function excludePrivateInboxes(JournalBuilder $messages): void {}

    /** @param Builder<Agent> $agents */
    public function excludeEditors(Builder $agents): void {}
}
