<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Hours;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Adds how long each hook took to the sums of its hour. It keeps no row for a hook, and only times and sorts: never a word
 * of a command, a file or a user.
 */
final readonly class HookHourLog
{
    /**
     * The table of the sums.
     */
    public const string TABLE = 'hook_hours';

    /**
     * The limits of the steps in which times are counted, in milliseconds.
     */
    public const array STEPS = [10, 25, 50, 100, 250, 500, 1000, 5000];

    /**
     * The step of a time longer than all limits.
     */
    public const string LONGEST_STEP = 'more';

    /**
     * The columns by which the rows of one hour differ.
     */
    private const array KEY_COLUMNS = ['hour', 'driver', 'hook_type', 'tool_type'];

    /**
     * The columns that hold a largest value, where every other holds a sum.
     */
    public const array LARGEST = ['replied_max_ms', 'door_max_ms'];

    /**
     * How many days the hours are kept.
     */
    private const int KEPT_DAYS = 30;

    /**
     * How long the last hook of an agent is remembered, in seconds; a later one has no gap.
     */
    private const int REMEMBERED_SECONDS = 3600;

    public function __construct(private ConnectionInterface $database, private Repository $cache) {}

    /**
     * Adds the hooks, in the order they came, to the sums of their hours: one write for all of them, in a transaction of
     * its own.
     *
     * @param  list<HookTiming>  $hooks
     */
    public function add(array $hooks): void
    {
        $rows = [];

        $byActor = new Collection($hooks)->groupBy(static fn (HookTiming $hook): string => $hook->actorId);

        foreach ($byActor as $actorId => $ofActor) {
            foreach ($this->valuesOfActor((string) $actorId, $ofActor->values()->all()) as $values) {
                $key = implode(' ', Arr::only($values, self::KEY_COLUMNS));

                $rows[$key] = self::sumOf($values, Option::fromArraysValue($rows, $key));
            }
        }

        // In the same order for every worker, so two that write the same rows never wait for each other in a circle.
        ksort($rows);

        if ($rows !== []) {
            $this->database->transaction(fn (): int => $this->write(array_values($rows)));
        }
    }

    /**
     * Deletes the hours that are kept no longer.
     */
    public function deleteOld(): void
    {
        $oldest = CarbonImmutable::now()->subDays(self::KEPT_DAYS);

        $this->database->table(self::TABLE)->where('hour', '<', $oldest)->delete();
    }

    /**
     * Adds the values to the rows of their hours, in one statement, as many hooks add to them at once.
     *
     * @param  non-empty-list<array<literal-string, string|int|CarbonImmutable>>  $rows
     * @return int
     */
    private function write(array $rows): int
    {
        $table = self::TABLE;
        $updates = [];

        foreach (array_diff(array_keys($rows[0]), ['id', ...self::KEY_COLUMNS]) as $column) {
            $updates[$column] = new Expression("{$table}.{$column} + excluded.{$column}");
        }

        foreach (self::LARGEST as $column) {
            $updates[$column] = new Expression("greatest({$table}.{$column}, excluded.{$column})");
        }

        return $this->database->table($table)->upsert($rows, self::KEY_COLUMNS, $updates);
    }

    /**
     * The values each hook of one agent adds to its row, and remembers the last of them for the hook after it.
     *
     * @param  string  $actorId
     * @param  list<HookTiming>  $hooks
     * @return list<array<literal-string, string|int|CarbonImmutable>>
     */
    private function valuesOfActor(string $actorId, array $hooks): array
    {
        $key = "hook-hours.{$actorId}";
        $before = Option::fromValue($this->cache->get($key));
        $values = [];

        foreach ($hooks as $hook) {
            $gap = $before->map(
                static fn (array $last): HookGap => HookGap::between($last['repliedAt'], $last['workMs'], $hook->cameAt),
            );

            $values[] = $this->valuesOf($hook, $gap);

            $before = new Some([
                'repliedAt' => $hook->repliedAt,
                'workMs' => $hook->recordedMs + $hook->afterMs,
            ]);
        }

        foreach ($before as $last) {
            $this->cache->put($key, $last, self::REMEMBERED_SECONDS);
        }

        return $values;
    }

    /**
     * The values of a hook together with those of the hooks before it in the same row.
     *
     * @param  array<literal-string, string|int|CarbonImmutable>  $values
     * @param  Option<array<literal-string, string|int|CarbonImmutable>>  $before  none for the first of the row
     * @return array<literal-string, string|int|CarbonImmutable>
     */
    private static function sumOf(array $values, Option $before = new None()): array
    {
        foreach ($before as $earlier) {
            foreach (array_diff(array_keys($values), ['id', ...self::KEY_COLUMNS]) as $column) {
                $values[$column] = self::combined($column, $values, $earlier);
            }
        }

        return $values;
    }

    /**
     * The values one hook adds to its row.
     *
     * @param  HookTiming  $hook
     * @param  Option<HookGap>  $gap  none for the first hook in a long while
     * @return array<literal-string, string|int|CarbonImmutable>
     */
    private function valuesOf(HookTiming $hook, Option $gap = new None()): array
    {
        $between = $gap->filterNot(static fn (HookGap $found): bool => $found->isBeside);
        $isTooShort = $between->filter(static fn (HookGap $found): bool => $found->isShorterThanWork)->isDefined();
        $gapMs = $between->map(static fn (HookGap $found): int => $found->milliseconds);
        $repliedMs = $hook->repliedMs();

        return [
            'id' => (string) Str::ulid(),
            'hour' => CarbonImmutable::createFromTimestamp($hook->cameAt)->startOfHour(),
            'driver' => $hook->driver,
            'hook_type' => $hook->hookType,
            'tool_type' => $hook->toolType,
            'hooks' => 1,
            'refused' => (int) $hook->isRefused,
            'spoken' => (int) $hook->isSpoken,
            'replied_ms' => $repliedMs,
            'replied_max_ms' => $repliedMs,
            'walked_ms' => $hook->walkedMs,
            'recorded_ms' => $hook->recordedMs,
            'after_ms' => $hook->afterMs,
            'lines' => (int) $hook->lineMs->isDefined(),
            'line_ms' => $hook->lineMs->getOrElse(0),
            'beside' => (int) ($gap->isDefined() && $between->isEmpty()),
            'gaps' => (int) $between->isDefined(),
            'gaps_too_short' => (int) $isTooShort,
            'gap_ms' => $gapMs->getOrElse(0),
            'doors' => (int) $hook->doorMs->isDefined(),
            'door_ms' => $hook->doorMs->getOrElse(0),
            'door_max_ms' => $hook->doorMs->getOrElse(0),
            ...self::countsPerStep('replied', new Some($repliedMs)),
            ...self::countsPerStep('gap', $gapMs),
            ...self::countsPerStep('door', $hook->doorMs),
        ];
    }

    /**
     * One under the step the time falls in and zero under every other, by the column of the step.
     *
     * @param  literal-string  $name
     * @param  Option<int>  $milliseconds
     * @return array<literal-string, int>
     */
    private static function countsPerStep(string $name, Option $milliseconds = new None()): array
    {
        $counts = [];

        foreach ([...self::STEPS, self::LONGEST_STEP] as $step) {
            $counts["{$name}_{$step}"] = 0;
        }

        foreach ($milliseconds as $time) {
            $step = array_find(self::STEPS, static fn (int $limit): bool => $time < $limit) ?? self::LONGEST_STEP;

            $counts["{$name}_{$step}"] = 1;
        }

        return $counts;
    }

    /**
     * The two values of the column as one.
     *
     * @param  string  $column
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $earlier
     * @return int
     */
    private static function combined(string $column, array $values, array $earlier): int
    {
        if (! in_array($column, self::LARGEST, true)) {
            return $values[$column] + $earlier[$column];
        }

        return max($values[$column], $earlier[$column]);
    }
}
