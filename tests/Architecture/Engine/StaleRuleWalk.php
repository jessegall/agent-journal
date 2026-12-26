<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Illuminate\Process\Pool;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The walk of the files for the rules without facts, in a process of its own that parses each file as it hands it to
 * them. Several walkers find every file parsed first, so none parses the file of another.
 */
final class StaleRuleWalk
{
    /**
     * The environment variable with how many processes share the files. One without it, as each takes about 400 MB and a
     * core from everything else on the computer.
     */
    private const string WALKERS_VARIABLE = 'ARCHITECTURE_WALKERS';

    /**
     * Enough to read every file for all rules at once, as after a change of the libraries.
     */
    private const string MEMORY_LIMIT = '1G';

    /**
     * Reads every file for the rules; nothing starts when there are none.
     *
     * @param  list<class-string<CodeValidator<mixed>>>  $rules
     */
    public static function run(array $rules): void
    {
        if ($rules === []) {
            return;
        }

        $started = microtime(true);

        if (self::walkerCount() > 1) {
            $parsed = CodeValidatorRegistry::index($rules);
            $indexSeconds = round(microtime(true) - $started, 1);

            CodeValidatorRegistry::notify("Architecture index: {$parsed} files parsed in {$indexSeconds}s");
        }

        $environment = ['WALK_RUN' => (string) Str::ulid()];
        $command = [PHP_BINARY, '-d', 'memory_limit='.self::MEMORY_LIMIT, 'tests/bin/walk-rules.php', ...$rules];

        $results = Process::pool(static function (Pool $pool) use ($environment, $command): void {
            foreach (range(1, self::walkerCount()) as $number) {
                $pool->as("walker {$number}")->path(base_path())->forever()->env($environment)->command($command);
            }
        })->start()->wait();

        foreach ($results->collect() as $result) {
            if ($result->failed()) {
                throw new RuntimeException("The walk of the stale rules failed: {$result->errorOutput()}{$result->output()}");
            }
        }

        $seconds = round(microtime(true) - $started, 1);

        CodeValidatorRegistry::notify('Architecture walk: '.count($rules)." stale rules in {$seconds}s");
    }

    /**
     * How many processes share the files.
     */
    public static function walkerCount(): int
    {
        return (int) Env::get(self::WALKERS_VARIABLE, 1);
    }
}
