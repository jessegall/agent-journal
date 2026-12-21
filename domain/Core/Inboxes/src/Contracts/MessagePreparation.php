<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

/**
 * Has something to do before the next message of an inbox is written, such as writing what has to stand before it.
 */
interface MessagePreparation
{
    /**
     * Prepares the inbox for the message the current actor is about to write.
     */
    public function prepare(string $inboxId): void;
}
