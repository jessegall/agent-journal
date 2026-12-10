<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ExtractChangeCommands;

/**
 * A handler that makes no model change, which the tool leaves alone.
 */
final class CloseDeskHandler
{
    public function handle(string $deskId): string
    {
        return strtoupper($deskId);
    }
}
