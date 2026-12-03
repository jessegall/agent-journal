<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

/**
 * Whether the current owner can hand a problem to a pair conversation, and that conversation's route, as Core sees it:
 * the conversation domain binds the real one, and without it every call refuses, so Ask for help is not offered.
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
     * The conversation's route, only once the owner's membership of it is confirmed.
     */
    public function authorizedUrl(string $inboxId): string;
}
