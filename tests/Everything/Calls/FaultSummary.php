<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

/**
 * Gathers what went wrong in a run and prints it after everything else, each fault once with what it happened to.
 */
final class FaultSummary
{
    /**
     * The variable that names the file in which the processes of one run gather, when there are several.
     */
    public const string FILE = 'EVERYTHING_REPORT';

    /**
     * How the fault of a call begins that is refused with every valid input.
     */
    public const string NEVER_RAN = 'no valid input runs it: ';

    /**
     * The fault of a call that took a value it has to refuse.
     */
    public const string TAKEN = 'took what it has to refuse';

    /**
     * How many of the names stand behind a fault.
     */
    private const int MOST_NAMES = 4;

    /**
     * How many are named of a fault that differs for each call, such as a value that was taken
     * or a call without an input that runs.
     */
    private const int MOST_NAMES_OF_TAKEN = 60;

    /**
     * The names of what each fault happened to.
     *
     * @var array<string, list<string>>
     */
    private static array $namesByFault = [];

    /**
     * How many calls of each kind were made.
     *
     * @var array<string, int>
     */
    private static array $calls = [];

    /**
     * Whether the summary is printed at the end of the process.
     */
    private static bool $isRegistered = false;

    /**
     * Notes the faults of the endpoint, the command or the tool with the name.
     *
     * @param  string  $name
     * @param  list<string>  $faults
     */
    public static function note(string $name, array $faults): void
    {
        self::handAtEnd();

        foreach ($faults as $fault) {
            self::$namesByFault[$fault][] = $name;
        }
    }

    /**
     * Notes the one fault of what has the name when it cannot be called, and gives it for the test.
     */
    public static function noted(string $name, string $fault): string
    {
        if (! UncallableRegistry::includes($name)) {
            self::note($name, [$fault]);
        }

        return $fault;
    }

    /**
     * Counts one call of the kind.
     */
    public static function count(string $kind): void
    {
        self::handAtEnd();

        self::$calls[$kind] = (self::$calls[$kind] ?? 0) + 1;
    }

    /**
     * Has what is gathered handed over once the process ends.
     */
    private static function handAtEnd(): void
    {
        if (! self::$isRegistered) {
            register_shutdown_function(self::hand(...));

            self::$isRegistered = true;
        }
    }

    /**
     * Prints what this process gathered, or adds it to the file of the run when several processes share one.
     */
    private static function hand(): void
    {
        $file = getenv(self::FILE);

        if (is_string($file) && $file !== '') {
            $line = json_encode([
                'calls' => self::$calls,
                'faults' => self::$namesByFault,
            ], JSON_THROW_ON_ERROR);

            file_put_contents($file, $line."\n", FILE_APPEND | LOCK_EX);

            return;
        }

        echo self::textOf(self::$calls, self::$namesByFault);
    }

    /**
     * What every process of a run gathered in the file, as one text.
     */
    public static function textFrom(string $file): string
    {
        $calls = [];
        $faults = [];

        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $gathered = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

            foreach ($gathered['calls'] as $kind => $count) {
                $calls[$kind] = ($calls[$kind] ?? 0) + $count;
            }

            $faults = array_merge_recursive($faults, $gathered['faults']);
        }

        return self::textOf($calls, $faults);
    }

    /**
     * Each fault, that of the most calls first, and how many calls were made.
     *
     * @param  array<string, int>  $calls
     * @param  array<string, list<string>>  $faults
     * @return string
     */
    private static function textOf(array $calls, array $faults): string
    {
        $lines = [''];

        // What no input runs stands last, and of the others the one of the most calls first.
        uksort($faults, static fn (string $one, string $other): int => (
            [str_starts_with($one, self::NEVER_RAN), count($faults[$other])] <=> [
                str_starts_with($other, self::NEVER_RAN),
                count($faults[$one]),
            ]
        ));

        $lines[] = '';
        $lines[] = '== '.count($faults).' different faults';

        foreach ($faults as $fault => $names) {
            $isForEachCall = $fault === self::TAKEN || str_starts_with($fault, self::NEVER_RAN);
            $limit = $isForEachCall ? self::MOST_NAMES_OF_TAKEN : self::MOST_NAMES;
            $shown = implode(' | ', array_slice(array_unique($names), 0, $limit));

            $lines[] = count($names)." x {$fault}";
            $lines[] = "      in {$shown}";
        }

        ksort($calls);

        foreach ($calls as $kind => $count) {
            $lines[] = "== {$count} calls: {$kind}";
        }

        return implode("\n", $lines)."\n";
    }
}
