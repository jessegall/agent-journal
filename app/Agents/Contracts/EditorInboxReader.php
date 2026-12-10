<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Models\Agent;
use App\Agents\Support\EditorInbox;
use App\Bus\Command;
use App\Messages\Models\Message;
use App\Models\Support\JournalBuilder;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/** What a domain that gives agents editors adds to their inboxes: the prompt, the editor's inbox and its upkeep. 
 * @deprecated
 */
interface EditorInboxReader
{
    /** Writes the editor prompt using the owner’s message and the bound profile. */
    public function promptFor(EditorInbox $editor, Message $message): AgentText;

    /** The editor inbox this owner holds for the subject. */
    public function currentForSubject(string $subjectKey, ActorReference $owner): EditorInbox|null;

    /**
     * The command that keeps the editor's binding alive after a message went through its inbox, and lets the owner's
     * save through when the message carries one; none when no domain gives agents editors.
     *
     * @return Option<Command<null>>
     */
    public function messageAdmission(
        EditorInbox $editor,
        string|null $messageId = null,
        int|null $saveVersion = null,
    ): Option;

    /** @param JournalBuilder<Message> $messages */
    public function excludePrivateInboxes(JournalBuilder $messages): void;

    /**
     * Leaves out the agents that are script editors.
     *
     * @param  Builder<Agent>  $agents
     */
    public function excludeEditors(Builder $agents): void;
}
