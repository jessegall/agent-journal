<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\Enums\CommandEntry;
use App\Bus\JournalCommandDispatcher;
use App\Processes\Commands\ReconcileLostRuns\ReconcileLostRunsCommand;
use Illuminate\Console\Command;

/**
 * Marks the runs whose supervisor fell silent as lost; the scheduler runs it every minute.
 */
final class ProcessReconcileCommand extends Command
{
    protected $signature = 'process:reconcile';

    protected $description = 'Mark runs whose supervisor fell silent as lost';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $lost = $dispatchers->runAsJournal(
            CommandEntry::HostControl,
            'process reconcile',
            new ReconcileLostRunsCommand(),
        )->get();

        $this->line("{$lost} runs marked lost.");

        return self::SUCCESS;
    }
}
