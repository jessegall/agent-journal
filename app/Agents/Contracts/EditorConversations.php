<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Dtos\ClosingWordsAdmission;
use App\Agents\Dtos\EditorConversation;
use App\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Reads the optional editor conversation and prepares its closing-word reply. */
interface EditorConversations
{
    public function currentFor(string $agentId): EditorConversation|null;

    public function admitClosingWords(string $inboxId, Agent $agent): ClosingWordsAdmission;

    public function isPrivateInbox(string $inboxId): bool;

    /** @return Builder<covariant Model>|null */
    public function privateInboxes(): Builder|null;
}
