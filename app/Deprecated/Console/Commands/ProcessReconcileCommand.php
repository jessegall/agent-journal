<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Processes\Commands\ReconcileLostRuns\ReconcileLostRunsCommand;
use Illuminate\Console\Command;

/**
 * Marks the runs whose supervisor fell silent as lost; the scheduler runs it every minute.
 *
 * @deprecated
 */
final class ProcessReconcileCommand extends Command
{
    protected $signature = 'process:reconcile';

    protected $description = 'Mark runs whose supervisor fell silent as lost';

    public function handle(JournalCommandDispatcher $dispatchers): int
    {
        $lost = $dispatchers->run('process reconcile', new ReconcileLostRunsCommand())->get();

        $this->line("{$lost} runs marked lost.");

        return self::SUCCESS;
    }
}
