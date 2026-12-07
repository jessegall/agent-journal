<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Contracts\EditorConversations;
use App\Actors\ActorReference;
use App\Agents\Dtos\ClosingWordsAdmission;
use App\Agents\Dtos\EditorConversation;
use App\Agents\Models\Agent;
use Closure;

/** Default conversation handling when no editor is installed. */
final readonly class NoEditorConversations implements EditorConversations
{
    public function currentFor(string $agentId): EditorConversation|null
    {
        return null;
    }

    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorConversation|null
    {
        return null;
    }

    public function admitPost(string $inboxId, ActorReference $sender, int|null $saveVersion): Closure|null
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

    public function privateInboxes(): null
    {
        return null;
    }
}
