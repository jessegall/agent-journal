<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Problems\Values\ProblemHandoffConversation;
use App\Support\ActorReference;

/**
 * The current owner's pair conversation with the agent a problem is handed to, as Core sees it: the conversation domain binds the real one, and
 * without the conversation domain every call refuses, so Ask for help is not offered.
 */
interface ProblemConversation
{
    /**
     * Whether the current owner can use a pair conversation, so Ask for help is offered.
     */
    public function isAvailable(): bool;

    /**
     * Refuses when the current owner cannot use a pair conversation.
     */
    public function assertAvailable(): void;

    /**
     * Opens or finds the current owner's authorized pair conversation with the recipient.
     */
    public function pairWith(ActorReference $recipient): ProblemHandoffConversation;

    /**
     * The conversation's route, only once the owner's membership of it is confirmed.
     */
    public function authorizedUrl(string $inboxId): string;
}
