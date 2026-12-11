<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MergeCommands;

use Tests\Fixtures\RefactorTools\MergeCommands\Retired\CloseTicketCommand;

/**
 * A caller whose retired command the template cannot fill, so the tool leaves it as it is.
 */
final class Stuck
{
    public function close(string $ticketId): CloseTicketCommand
    {
        return new CloseTicketCommand($ticketId);
    }
}
