<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Actors\ActorReference;
use App\Agents\Support\EditorInbox;

/**
 * An agent's binding to the inbox it edits through, as a domain that gives agents editors keeps it.
 *
 * @deprecated
 */
interface EditorBinding
{
    /**
     * The inbox the binding edits through, as a value.
     */
    public function editorInbox(): EditorInbox;

    /**
     * Refuses a post from anyone the binding is not bound to.
     */
    public function assertBoundTo(ActorReference $sender): void;

    /**
     * Whether the agent may leave its closing words in the binding's inbox: it holds the binding and the binding is
     * not removed.
     */
    public function allowsClosingWordsOf(ActorReference $agent): bool;
}
