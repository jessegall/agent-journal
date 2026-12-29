<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use Throwable;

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
     * An error with the exception behind it that was logged, by its id.
     */
    private function loggedException(Throwable $failure): string
    {
        $exception = LoggedExceptionData::fromThrowable($failure);

        return $this->logged(LogSeverity::Error, $failure->getMessage(), new Some($exception));
    }

    /**
     * What was logged, by its id.
     *
     * @param  LogSeverity  $severity
     * @param  string  $message
     * @param  Option<LoggedExceptionData>  $exception
     * @return string
     */
    private function logged(LogSeverity $severity, string $message, Option $exception = new None()): string
    {
        $data = RecordSystemLogEntryData::new($severity, $message, exception: $exception);

        return $this->dispatch(new RecordSystemLogEntryCommand($data))->id;
    }
}
