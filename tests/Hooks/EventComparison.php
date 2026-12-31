<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Tests\Hooks\Counting\WorkCounts;

/**
 * Names what costs more in one report of a played recording than in an earlier one, by class.
 */
final readonly class EventComparison
{
    /**
     * The kinds of work one of a class is held to, with what each adds up.
     */
    private const array KINDS = [
        'queries' => ['queries'],
        'rows given back' => ['rows given back'],
        'models loaded' => ['models loaded'],
        'jobs queued' => ['jobs queued'],
        'broadcasts' => ['broadcasts'],
        'cache' => ['cache hits', 'cache misses', 'cache writes', 'cache clears'],
    ];

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $now
     */
    public function __construct(private array $before, private array $now) {}

    public function text(): string
    {
        $more = $this->costlier();

        return implode("\n", [
            $more === [] ? 'Nothing costs more than before.' : 'Costs more than before, per one of its class:',
            ...$more,
            ...$this->newNames(),
        ])."\n";
    }

    /**
     * One line for each class and kind of work of which one takes more now than before, the biggest growth first.
     *
     * @return list<string>
     */
    public function costlier(): array
    {
        $lines = [];

        foreach (array_intersect_key($this->costsOf($this->now), $this->costsOf($this->before)) as $name => $now) {
            $before = $this->costsOf($this->before)[$name];

            foreach (self::KINDS as $kind => $counted) {
                $was = self::each($before, $counted);
                $is = self::each($now, $counted);

                if (round($is - $was, 2) > 0) {
                    $lines[] = [$is - $was, sprintf('  %-70s %-16s %10.2f | %10.2f', $name, $kind, $was, $is)];
                }
            }
        }

        usort($lines, static fn (array $one, array $other): int => $other[0] <=> $one[0] ?: $one[1] <=> $other[1]);

        return array_column($lines, 1);
    }

    /**
     * @return list<string>
     */
    private function newNames(): array
    {
        $names = array_keys(array_diff_key($this->costsOf($this->now), $this->costsOf($this->before)));

        if ($names === []) {
            return [];
        }

        sort($names);

        return ['', 'New, with nothing to compare:', ...array_map(static fn (string $name): string => "  {$name}", $names)];
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, array<string, int>>
     */
    private function costsOf(array $report): array
    {
        return $report['work'][WorkCounts::COSTS] ?? [];
    }

    /**
     * @param  array<string, int>  $took
     * @param  list<string>  $counted
     */
    private static function each(array $took, array $counted): float
    {
        $all = array_sum(array_map(static fn (string $kind): int => $took[$kind] ?? 0, $counted));

        return $all / max(1, $took[WorkCounts::TIMES] ?? 1);
    }
}
