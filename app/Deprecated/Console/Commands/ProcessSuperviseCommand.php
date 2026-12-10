<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Processes\Watched\WatchedProcessService;
use Illuminate\Console\Command;

/**
 * Supervises one run an agent started with start_process, from its claim to its end; it starts once the run is kept.
 *
 * @deprecated
 */
final class ProcessSuperviseCommand extends Command
{
    protected $signature = 'process:supervise {run : the id of the watched run}';

    protected $description = 'Run and watch one command an agent started with start_process';

    public function handle(WatchedProcessService $watched): int
    {
        $watched->supervise((string) $this->argument('run'));

        return self::SUCCESS;
    }
}
