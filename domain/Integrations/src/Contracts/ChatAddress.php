<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

/**
 * Gives the address of the page of a chat, while there are such pages.
 */
interface ChatAddress
{
    /**
     * The address of the chat.
     */
    public function hrefOf(string $inboxId): string;
}
