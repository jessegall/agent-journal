<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Shell\Contracts\JournalProcessSupervisor;
use App\Engine\Shell\Events\JournalWorkEnded;

/**
 * Ends the process of work of the journal with the work itself.
 */
final readonly class EndJournalProcess
{
    public function __construct(private JournalProcessSupervisor $processes) {}

    public function handle(JournalWorkEnded $ended): void
    {
        $this->processes->end($ended->endedWork());
    }
}
