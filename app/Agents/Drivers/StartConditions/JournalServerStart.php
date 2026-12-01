<?php

declare(strict_types=1);

namespace App\Agents\Drivers\StartConditions;

use App\Processes\Contracts\Condition;
use App\Values\DriverStart;

/**
 * A start that runs the journal's MCP server: it was handed one, and no account of it reaches the journal by its CLI.
 *
 * @implements Condition<DriverStart>
 */
final readonly class JournalServerStart implements Condition
{
    /**
     * @param  DriverStart  $start
     */
    public function holdsFor(object $start): bool
    {
        return $start->journalServer !== null && $start->account?->loadsJournalServer() !== false;
    }
}
