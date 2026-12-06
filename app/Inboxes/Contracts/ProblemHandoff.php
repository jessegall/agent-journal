<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

/** An installed destination for asking an agent for help in an inbox. */
interface ProblemHandoff
{
    /**
     * Whether a problem can be handed over to a chat in this journal.
     */
    public function isAvailable(): bool;

    /**
     * Refuses a handover when no chat can take a problem here.
     */
    public function assertAvailable(): void;

    /**
     * The address of the chat a problem was handed to, for a viewer who is one of its members.
     */
    public function authorizedUrl(string $inboxId): string;
}
