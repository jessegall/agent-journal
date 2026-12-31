<?php

declare(strict_types=1);

namespace App\Engine\SystemLog;

use App\Engine\Options\Option;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Jobs\WriteSystemLogEntry;
use App\Engine\Utils\SensitiveTextMasker;
use Illuminate\Container\Container;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Str;
use Monolog\Formatter\NormalizerFormatter;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Override;
use Throwable;

/**
 * Sends everything that is logged, exceptions included, to the system log of the journal.
 */
final class SystemLogHandler extends AbstractProcessingHandler
{
    /**
     * The name the logger gives an exception among the data.
     */
    private const string EXCEPTION = 'exception';

    /**
     * How many characters of a message and of its data are kept.
     */
    private const int MESSAGE_LIMIT = 1000;

    private const int DATA_LIMIT = 50000;

    public function __construct(
        private readonly LogSourceReader $sources,
        int|string|Level $level = Level::Info,
    ) {
        parent::__construct($level);
    }

    /**
     * Queues the entry, so whoever logs does not wait for it. The log outlives a request, and the bus of the jobs does
     * not.
     */
    #[Override]
    protected function write(LogRecord $record): void
    {
        $jobs = Container::getInstance()->make(Dispatcher::class);

        $jobs->dispatch(new WriteSystemLogEntry($this->entryOf($record)));
    }

    /**
     * The record as an entry, its sensitive values masked.
     */
    private function entryOf(LogRecord $record): RecordSystemLogEntryData
    {
        $failure = $this->exceptionOf($record);
        $text = $failure->map(LoggedExceptionData::messageOf(...))->getOrElse($record->message);
        $message = Str::limit(SensitiveTextMasker::mask($text), self::MESSAGE_LIMIT);

        $exception = $failure->map(LoggedExceptionData::fromThrowable(...));

        return RecordSystemLogEntryData::new(
            severity: LogSeverity::ofLevel($record->level),
            message: $message,
            source: $this->sources->current(),
            data: self::dataOf($record),
            exception: $exception,
        );
    }

    /**
     * The exception the record was logged with.
     *
     * @param  LogRecord  $record
     * @return Option<Throwable>
     */
    private function exceptionOf(LogRecord $record): Option
    {
        return Option::fromValue($record->context[self::EXCEPTION] ?? null)
            ->filter(static fn (mixed $value): bool => $value instanceof Throwable);
    }

    /**
     * The data logged beside the message as JSON; none when there is none.
     *
     * @param  LogRecord  $record
     * @return Option<string>
     */
    private static function dataOf(LogRecord $record): Option
    {
        $context = array_diff_key($record->context, [self::EXCEPTION => true]);

        if ($context === []) {
            return Option::fromValue(null);
        }

        $values = SensitiveTextMasker::maskValues((array) new NormalizerFormatter()->normalizeValue($context));
        $json = json_encode($values, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return Option::fromValue(Str::limit((string) $json, self::DATA_LIMIT));
    }
}
