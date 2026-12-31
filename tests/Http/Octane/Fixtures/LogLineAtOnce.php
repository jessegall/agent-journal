<?php

declare(strict_types=1);

namespace Tests\Http\Octane\Fixtures;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;

/**
 * A job that is not queued and changes a record, as the ones that mark something in a chat do.
 */
final readonly class LogLineAtOnce implements Job
{
    public function __construct(public string $line) {}

    /**
     * Writes the line in the system log.
     */
    public function handle(CommandBus $commands): void
    {
        $entry = RecordSystemLogEntryData::new(LogSeverity::Warning, $this->line);

        $commands->dispatch(new RecordSystemLogEntryCommand($entry));
    }
}
