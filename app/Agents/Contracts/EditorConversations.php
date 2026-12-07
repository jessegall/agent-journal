<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Actors\ActorReference;
use App\Agents\Dtos\ClosingWordsAdmission;
use App\Agents\Dtos\EditorConversation;
use App\Agents\Models\Agent;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Reads the optional editor conversation and prepares its closing-word reply. */
interface EditorConversations
{
    public function currentFor(string $agentId): EditorConversation|null;

    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorConversation|null;

    /** @return (Closure(string): \App\Bus\Results\AfterCommit)|null */
    public function admitPost(string $inboxId, ActorReference $sender, int|null $saveVersion): Closure|null;

    public function admitClosingWords(string $inboxId, Agent $agent): ClosingWordsAdmission;

    public function isPrivateInbox(string $inboxId): bool;

    /** @return Builder<covariant Model>|null */
    public function privateInboxes(): Builder|null;
}
