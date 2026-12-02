<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Commands\StopLapsedSubagents\StopLapsedSubagentsCommand;
use App\Bus\Contracts\JournalCommands;
use App\Bus\Enums\CommandEntry;
use Illuminate\Console\Command;

/**
 * Stops the child agents whose parent ended or went quiet; the scheduler runs it every thirty seconds.
 */
final class StopLapsedSubagentsConsoleCommand extends Command
{
    /**
     * The trusted entry the journal stops lapsed children under.
     */
    public const string TRUSTED_ENTRY = 'subagent lease';

    protected $signature = 'agents:stop-lapsed-subagents';

    protected $description = 'Stop child agents whose parent ended or went quiet';

    public function handle(JournalCommands $commands): int
    {
        $lapsed = $commands->runAsJournal(
            CommandEntry::HostControl,
            self::TRUSTED_ENTRY,
            new StopLapsedSubagentsCommand(),
        );

        $this->line("{$lapsed} child jobs stopped.");

        return self::SUCCESS;
    }
}
