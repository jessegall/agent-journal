<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MergeCommands;

use Tests\Fixtures\RefactorTools\MergeCommands\Retired\CloseTicketCommand;

/**
 * A caller that builds the retired command and a method that uses none.
 */
final class Desk
{
    public function close(string $ticketId): CloseTicketCommand
    {
        return new CloseTicketCommand($ticketId);
    }

    public function label(): string
    {
        return 'desk';
    }
}
