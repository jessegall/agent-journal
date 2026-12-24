<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Contracts;

/**
 * Names what the agents of a shared chat can use once they may work there, such as the integrations of its owner, so a
 * user sees that before they allow it.
 */
interface LinkedWorkSource
{
    /**
     * The names of what they can use in the chat; empty when there is nothing.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function namesFor(string $inboxId): array;
}
