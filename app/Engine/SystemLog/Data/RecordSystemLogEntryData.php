<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use App\Engine\SystemLog\Enums\LogSeverity;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Something that was logged: how bad it is, what it says, where it came from, its data and the exception behind it.
 */
final class RecordSystemLogEntryData extends CommandData
{
    /**
     * The key in the data of a warning that says a part of the journal could not do its work.
     */
    public const string COULD_NOT_WORK = 'couldNotWork';

    /**
     * An id, a quoted value, the values of a key, a hexadecimal id with a digit in it and a number.
     */
    private const array VALUE_PATTERNS = [
        '/\b[0-9a-z]{26}\b/i',
        "/'[^']*'/",
        '/=\([^()]*\)/',
        '/\b(?=[a-f-]*\d)[0-9a-f]{8}[0-9a-f-]*\b/i',
        '/\d+/',
    ];

    /**
     * @param  LogSeverity  $severity
     * @param  string  $message
     * @param  Option<string>  $source  the route or the command it came from
     * @param  Option<string>  $data  the data logged with it, as JSON
     * @param  Option<LoggedExceptionData>  $exception
     */
    public function __construct(
        public readonly LogSeverity $severity,
        #[Max(2000)]
        public readonly string $message,
        public readonly Option $source,
        public readonly Option $data,
        public readonly Option $exception,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  LogSeverity  $severity
     * @param  string  $message
     * @param  string|Option<string>|null  $source
     * @param  string|Option<string>|null  $data
     * @param  LoggedExceptionData|Option<LoggedExceptionData>|null  $exception
     * @return static
     */
    public static function new(
        LogSeverity $severity,
        string $message,
        string|Option|null $source = null,
        string|Option|null $data = null,
        LoggedExceptionData|Option|null $exception = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Whether a part of the journal could not do its work: an error, or a warning that says so.
     */
    public function isFailure(): bool
    {
        if ($this->severity->is(LogSeverity::Error)) {
            return true;
        }

        return $this->data->filter(self::saysCouldNotWork(...))->isDefined();
    }

    /**
     * What makes two entries the same: what they say without ids and numbers, with the place an exception was thrown or
     * else the severity.
     */
    public function fingerprint(): string
    {
        foreach ($this->exception as $exception) {
            return md5("{$exception->class}|{$exception->file}|{$exception->line}|{$this->messageWithoutValues()}");
        }

        return md5("{$this->severity->value}|{$this->messageWithoutValues()}");
    }

    /**
     * Whether the logged data says that a part of the journal could not do its work.
     */
    private static function saysCouldNotWork(string $json): bool
    {
        $values = json_decode($json, true);

        return is_array($values) && ($values[self::COULD_NOT_WORK] ?? false) === true;
    }

    /**
     * The message with a question mark for what differs each time.
     */
    private function messageWithoutValues(): string
    {
        return (string) preg_replace(self::VALUE_PATTERNS, '?', $this->message);
    }
}
