<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

/**
 * The work of a play as lines for people, beside that of an earlier one: all of it, what one request, job or command
 * took, and what it was, each with the biggest change on top.
 */
final readonly class WorkText
{
    /**
     * How many lines a group has at most; all of it stands in the JSON beside the report.
     */
    private const int MOST_LINES = 12;

    /**
     * How many kinds of requests, jobs and commands are named at most.
     */
    private const int MOST_COSTS = 40;

    /**
     * The title of a group whose name does not say what its lines are.
     */
    private const array TITLES = ['queries' => 'Queries by table'];

    /**
     * What one request, job or command took, as the columns name it, with the kinds of work they add up.
     */
    private const array COLUMNS = [
        'queries' => ['queries'],
        'records' => ['models loaded', 'models written'],
        'cache' => ['cache hits', 'cache misses', 'cache writes', 'cache clears'],
        'files' => ['files read', 'files written'],
        'sent out' => ['requests sent out', 'broadcasts'],
    ];

    /**
     * @param  array<string, array<string, mixed>>  $now
     * @param  array<string, array<string, mixed>>  $before  empty without an earlier play
     */
    public function __construct(private array $now, private array $before) {}

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        $groups = array_keys($this->now + $this->before);
        $parts = array_diff($groups, [WorkCounts::TOTALS, WorkCounts::COSTS]);

        sort($parts);

        $lines = [
            ...$this->linesOf(WorkCounts::TOTALS, 'All the work', PHP_INT_MAX),
            ...$this->costLines(),
        ];

        foreach ($parts as $group) {
            $title = self::TITLES[$group] ?? ucfirst($group);

            $lines = [...$lines, ...$this->linesOf($group, $title, $this->mostLinesOf($group))];
        }

        return $lines;
    }

    /**
     * Every command that was done again is named, and only the first lines of any other group.
     */
    private function mostLinesOf(string $group): int
    {
        return $group === DoneAgainCounter::COMMANDS ? PHP_INT_MAX : self::MOST_LINES;
    }

    /**
     * The group under its title, the biggest change first, or the most when there is nothing to compare with.
     *
     * @return list<string>
     */
    private function linesOf(string $group, string $title, int $most): array
    {
        $now = $this->now[$group] ?? [];
        $before = $this->before[$group] ?? [];
        $names = array_map(strval(...), array_keys($now + $before));

        $weights = [];

        foreach ($names as $name) {
            $weights[$name] = $this->weightOf($group, $before[$name] ?? 0, $now[$name] ?? 0);
        }

        usort($names, static fn (string $one, string $other): int => $weights[$other] <=> $weights[$one]
            ?: abs($now[$other] ?? 0) <=> abs($now[$one] ?? 0)
            ?: $one <=> $other);

        $lines = ['', $title.($this->before === [] ? '' : ', before | now')];

        foreach (array_slice($names, 0, $most) as $name) {
            $hasBytes = str_contains($group, 'bytes') || ($group === WorkCounts::TOTALS && str_contains($name, 'bytes'));

            $lines[] = $this->line($name, $before[$name] ?? 0, $now[$name] ?? 0, $hasBytes);
        }

        if (count($names) > $most) {
            $lines[] = sprintf('  … and %d more in the JSON', count($names) - $most);
        }

        return $lines;
    }

    /**
     * How high a line stands: by its change, which for the totals is a part of what it was, as their counts measure different work.
     */
    private function weightOf(string $group, int $before, int $now): float
    {
        if ($this->before === []) {
            return $group === WorkCounts::TOTALS ? 0 : abs($now);
        }

        $change = abs($now - $before);

        return $group === WorkCounts::TOTALS ? $change / max(1, $before, $now) : $change;
    }

    /**
     * What one request, job or command of each kind took, those that took the most queries together first.
     *
     * @return list<string>
     */
    private function costLines(): array
    {
        $now = $this->now[WorkCounts::COSTS] ?? [];
        $before = $this->before[WorkCounts::COSTS] ?? [];
        $names = array_keys($now + $before);
        $sizes = [];

        foreach ($names as $name) {
            $sizes[$name] = max($now[$name]['queries'] ?? 0, $before[$name]['queries'] ?? 0);
        }

        usort($names, static fn (string $one, string $other): int => $sizes[$other] <=> $sizes[$one] ?: $one <=> $other);

        $head = sprintf('%-64s %15s', '', 'times');

        foreach (array_keys(self::COLUMNS) as $column) {
            $head .= sprintf(' %15s', $column);
        }

        $lines = [
            '',
            'What one request, job or command took'.($this->before === [] ? '' : ', before | now'),
            rtrim($head),
        ];

        foreach (array_slice($names, 0, self::MOST_COSTS) as $name) {
            $lines[] = $this->costLine($name, $before[$name] ?? [], $now[$name] ?? []);
        }

        return $lines;
    }

    /**
     * @param  string  $name
     * @param  array<string, int>  $before
     * @param  array<string, int>  $now
     * @return string
     */
    private function costLine(string $name, array $before, array $now): string
    {
        $line = sprintf('  %-62s %15s', mb_substr($name, 0, 62), $this->pair(
            (string) ($before[WorkCounts::TIMES] ?? 0),
            (string) ($now[WorkCounts::TIMES] ?? 0),
        ));

        foreach (self::COLUMNS as $kinds) {
            $line .= sprintf(' %15s', $this->pair(self::costOf($before, $kinds), self::costOf($now, $kinds)));
        }

        return $line;
    }

    /**
     * What one of them took of these kinds together.
     *
     * @param  array<string, int>  $took
     * @param  list<string>  $kinds
     * @return string
     */
    private static function costOf(array $took, array $kinds): string
    {
        if (! isset($took[WorkCounts::TIMES])) {
            return '-';
        }

        $all = array_sum(array_map(static fn (string $kind): int => $took[$kind] ?? 0, $kinds));

        return sprintf('%.1f', $all / $took[WorkCounts::TIMES]);
    }

    private function pair(string $before, string $now): string
    {
        return $this->before === [] ? $now : "{$before} | {$now}";
    }

    private function line(string $name, int $before, int $now, bool $hasBytes): string
    {
        $figure = $hasBytes ? self::bytes(...) : number_format(...);
        $text = sprintf('  %-100s', mb_strimwidth($name, 0, 100, '…'));

        if ($this->before === []) {
            return $text.sprintf(' %14s', $figure($now));
        }

        $change = match (true) {
            $before === $now => 'same',
            $before === 0 => 'new',
            default => sprintf('%+.0f%%', 100 * ($now - $before) / abs($before)),
        };

        return $text.sprintf(' %14s | %14s %7s', $figure($before), $figure($now), $change);
    }

    private static function bytes(int $bytes): string
    {
        foreach (['GB' => 1_000_000_000, 'MB' => 1_000_000, 'KB' => 1_000] as $unit => $size) {
            if (abs($bytes) >= $size) {
                return number_format($bytes / $size, 1)." {$unit}";
            }
        }

        return "{$bytes} B";
    }
}
