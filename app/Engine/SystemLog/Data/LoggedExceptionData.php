<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Data;

use App\Engine\Data\JournalData;
use App\Engine\Utils\SensitiveTextMasker;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Throwable;

/**
 * An exception as the system log keeps it: what it is, where it was thrown and the calls that led there, without the
 * values those were given.
 */
#[TypeScript]
final class LoggedExceptionData extends JournalData
{
    /**
     * @param  string  $class
     * @param  string  $file
     * @param  int  $line
     * @param  list<string>  $trace
     */
    public function __construct(
        public readonly string $class,
        public readonly string $file,
        public readonly int $line,
        public readonly array $trace,
    ) {}

    /**
     * The exception, each call of its trace on a line.
     */
    public static function fromThrowable(Throwable $failure): self
    {
        $calls = array_map(self::callOf(...), $failure->getTrace());

        return self::from([
            'class' => $failure::class,
            'file' => self::pathOf($failure->getFile()),
            'line' => $failure->getLine(),
            'trace' => $calls,
        ]);
    }

    /**
     * What the exception says, without the values of a query.
     */
    public static function messageOf(Throwable $failure): string
    {
        $cause = $failure->getPrevious();

        if ($failure instanceof QueryException && $cause !== null) {
            return self::messageOf($cause);
        }

        $firstLine = Str::before($failure->getMessage(), "\n");

        return SensitiveTextMasker::mask($firstLine);
    }

    /**
     * One call of the trace: its place, then the method.
     *
     * @param  array{file?: string, line?: int, class?: string, type?: string, function: string}  $call
     * @return string
     */
    private static function callOf(array $call): string
    {
        $method = implode([...Arr::only($call, ['class', 'type']), $call['function']]);

        if (! isset($call['file'], $call['line'])) {
            return $method;
        }

        $file = self::pathOf($call['file']);

        return "{$file}:{$call['line']} {$method}";
    }

    /**
     * The file from the folder of the journal.
     */
    private static function pathOf(string $file): string
    {
        return Str::after($file, base_path().'/');
    }
}
