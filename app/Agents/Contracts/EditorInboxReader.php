<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Support\ClosingWordsAdmission;
use App\Agents\Support\EditorInbox;
use App\Bus\Results\AfterCommit;
use App\Messages\Models\Message;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Reads the optional editor inbox and prepares its closing-word reply. */
interface EditorInboxReader
{
    public function currentFor(string $agentId): EditorInbox|null;

    public function promptFor(EditorInbox $editor, Message $message): AgentText;

    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorInbox|null;

    /** @return (Closure(string): AfterCommit)|null */
    public function admitPost(string $inboxId, ActorReference $sender, int|null $saveVersion): Closure|null;

    public function admitClosingWords(string $inboxId, Agent $agent): ClosingWordsAdmission;

    public function isPrivateInbox(string $inboxId): bool;

    /** @return Builder<covariant Model>|null */
    public function privateInboxes(): Builder|null;
}
