<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

/**
 * Whether the current owner can open a pair conversation to be helped in, and that conversation's route: the domain
 * that holds conversations binds the real one, and without it every call refuses, so no help is offered.
 */
interface HelpConversation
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
