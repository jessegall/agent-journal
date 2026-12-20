<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;

/**
 * Writes entries in the system log for a test.
 */
trait SeedsSystemLog
{
    /**
     * A warning that was logged, by its id.
     */
    private function loggedWarning(string $message): string
    {
        return $this->logged(LogSeverity::Warning, $message);
    }

    /**
     * An error that was logged, by its id.
     */
    private function loggedError(string $message): string
    {
        return $this->logged(LogSeverity::Error, $message);
    }

    /**
     * What was logged, by its id.
     */
    private function logged(LogSeverity $severity, string $message): string
    {
        $data = RecordSystemLogEntryData::new($severity, $message);

        return $this->dispatch(new RecordSystemLogEntryCommand($data))->id;
    }
}
