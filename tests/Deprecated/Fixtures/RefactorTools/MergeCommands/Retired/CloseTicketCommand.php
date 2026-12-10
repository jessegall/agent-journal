<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MergeCommands\Retired;

/**
 * A command the merge retires.
 */
final readonly class CloseTicketCommand
{
    public function __construct(public string $ticketId) {}
}
