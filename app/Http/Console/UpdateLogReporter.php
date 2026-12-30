<?php

declare(strict_types=1);

namespace App\Http\Console;

use App\Http\Live\UpdateLogBroadcaster;
use Illuminate\Console\Command;
use Override;

/**
 * Passes on the host updater's report that the log of its update grew, so an open log runs along.
 */
final class UpdateLogReporter extends Command
{
    /**
     * {@inheritDoc}
     */
    protected $signature = 'journal:update-log-reported {sent : how many lines were sent before}';

    /**
     * Names the command with its text.
     */
    #[Override]
    protected function configure(): void
    {
        $this->setDescription(__('core.engine.updates.console.update_log_reporter.description'));
    }

    /**
     * Sends the new lines and gives success.
     */
    public function handle(UpdateLogBroadcaster $log): int
    {
        $log->send((int) $this->argument('sent'));

        return self::SUCCESS;
    }
}
