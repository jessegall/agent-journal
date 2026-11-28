<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Problems\Values\ProblemChat;
use App\Support\ActorReference;

/**
 * The current owner's pair chat with the agent a problem is handed to, as Core sees it: Chat binds the real one, and
 * without Chat every call refuses, so Ask for help is not offered.
 */
interface ProblemConversation
{
    /**
     * Whether the current owner can use a pair chat, so Ask for help is offered.
     */
    public function isAvailable(): bool;

    /**
     * Refuses when the current owner cannot use a pair chat.
     */
    public function assertAvailable(): void;

    /**
     * Opens or finds the current owner's authorized pair chat with the recipient.
     */
    public function pairWith(ActorReference $recipient): ProblemChat;

    /**
     * The chat's route, only once the owner's membership of it is confirmed.
     */
    public function authorizedUrl(string $inboxId): string;
}
