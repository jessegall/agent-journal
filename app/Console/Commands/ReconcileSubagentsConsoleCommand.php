<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Commands\ReconcileSubagents\ReconcileSubagentsCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Illuminate\Console\Command;

/**
 * Sweeps the delegated jobs: overdue ones end, lost child session starts and stops are tried again; the scheduler runs
 * it every minute.
 */
final class ReconcileSubagentsConsoleCommand extends Command
{
    /**
     * The trusted entry the journal sweeps delegated jobs under.
     */
    public const string TRUSTED_ENTRY = 'subagent reconcile';

    protected $signature = 'agents:reconcile-subagents';

    protected $description = 'End overdue child jobs and retry lost child session starts and stops';

    public function handle(JournalCommands $commands): int
    {
        $touched = $commands->runAsJournal(
            CommandEntry::HostControl,
            self::TRUSTED_ENTRY,
            new ReconcileSubagentsCommand(),
        );

        $this->line("{$touched} child jobs moved on.");

        return self::SUCCESS;
    }
}
