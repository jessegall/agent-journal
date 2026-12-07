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
use App\Support\Eloquent\JournalBuilder;
use Closure;

/** Reads the optional editor inbox and prepares its closing-word reply. */
interface EditorInboxReader
{
    /** The current editor conversation for this agent, if one is active. */
    public function currentFor(string $agentId): EditorInbox|null;

    /** Writes the editor prompt using the owner’s message and the bound profile. */
    public function promptFor(EditorInbox $editor, Message $message): AgentText;

    /** The current editor conversation this owner holds for the subject. */
    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorInbox|null;

    /** @return (Closure(string): AfterCommit)|null */
    public function admitPost(string $inboxId, ActorReference $sender, int|null $saveVersion = null): Closure|null;

    /** Checks the editor binding before admitting the agent’s closing words. */
    public function admitClosingWords(string $inboxId, Agent $agent): ClosingWordsAdmission;

    /** Whether the inbox belongs to a script editor binding. */
    public function isPrivateInbox(string $inboxId): bool;

    /** @param JournalBuilder<Message> $messages */
    public function excludePrivateInboxes(JournalBuilder $messages): void;
}
