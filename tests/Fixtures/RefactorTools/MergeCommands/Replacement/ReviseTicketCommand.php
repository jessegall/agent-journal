<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MergeCommands\Replacement;

/**
 * The command that takes the place of the retired one.
 */
final readonly class ReviseTicketCommand
{
    public function __construct(public string $ticketId, public bool $isClosed) {}
}
