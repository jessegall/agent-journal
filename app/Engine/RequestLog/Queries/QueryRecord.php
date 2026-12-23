<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Queries;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;

/**
 * The queries and loaded models of one request or job, gathered while it runs.
 */
final class QueryRecord
{
    /**
     * The most different queries a summary names, those that took the longest first.
     */
    private const int QUERY_LIMIT = 25;

    /**
     * The most characters a summary keeps of a query.
     */
    private const int TEXT_LIMIT = 600;

    /**
     * The most steps back a position is looked for.
     */
    private const int STEP_LIMIT = 70;

    /**
     * The most positions of the project's code kept of one query.
     */
    private const int POSITION_LIMIT = 4;

    /**
     * Each query with how often it was made, how long that took and from where.
     *
     * @var array<string, array{count: int, ms: float, positions: list<string>}>
     */
    private array $queries = [];

    /**
     * How many models of each class were loaded.
     *
     * @var array<string, int>
     */
    private array $models = [];

    /**
     * When it started.
     */
    private readonly float $startedAt;

    public function __construct()
    {
        $this->startedAt = microtime(true);
    }

    /**
     * Adds a query, without the values in its text.
     */
    public function addQuery(QueryExecuted $query): void
    {
        $text = Str::limit((string) preg_replace("/'(?:[^']|'')*'/", '?', $query->sql), self::TEXT_LIMIT);
        $known = $this->queries[$text] ?? ['count' => 0, 'ms' => 0.0, 'positions' => self::positions()];

        $this->queries[$text] = [
            'count' => $known['count'] + 1,
            'ms' => $known['ms'] + (float) $query->time,
            'positions' => $known['positions'],
        ];
    }

    /**
     * Counts a loaded model of the class.
     */
    public function addModel(string $class): void
    {
        $this->models[$class] = ($this->models[$class] ?? 0) + 1;
    }

    /**
     * How long it took, its queries with the slowest first, and the models it loaded.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $queries = $this->queries;

        uasort($queries, static fn (array $one, array $other): int => $other['ms'] <=> $one['ms']);
        arsort($this->models);

        return [
            'ms' => (int) round((microtime(true) - $this->startedAt) * 1000),
            'queries' => array_sum(array_column($queries, 'count')),
            'queryMs' => (int) round(array_sum(array_column($queries, 'ms'))),
            'memoryMb' => (int) round(memory_get_usage() / 1_000_000),
            'models' => $this->models,
            'slowest' => self::linesOf(array_slice($queries, 0, self::QUERY_LIMIT, preserve_keys: true)),
        ];
    }

    /**
     * Each query as one line of the summary.
     *
     * @param  array<string, array{count: int, ms: float, positions: list<string>}>  $queries
     * @return list<array{sql: string, count: int, ms: float, positions: list<string>}>
     */
    private static function linesOf(array $queries): array
    {
        return array_map(
            static fn (string $sql, array $query): array => [
                'sql' => $sql,
                'count' => $query['count'],
                'ms' => round($query['ms'], 1),
                'positions' => $query['positions'],
            ],
            array_keys($queries),
            $queries,
        );
    }

    /**
     * The nearest positions in the project's own code the query came from, as file and line.
     *
     * @return list<string>
     */
    private static function positions(): array
    {
        $positions = [];

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, self::STEP_LIMIT) as $step) {
            $file = Str::after($step['file'] ?? '', base_path().'/');

            if (Str::startsWith($file, ['app/', 'domain/']) && ! Str::startsWith($file, 'app/Engine/RequestLog/')) {
                $positions[] = $file.':'.($step['line'] ?? 0);
            }
        }

        return array_slice($positions, 0, self::POSITION_LIMIT);
    }
}
