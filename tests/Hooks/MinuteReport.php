<?php

declare(strict_types=1);

namespace Tests\Hooks;

/**
 * What came out of a played minute, beside what came out of it on an earlier version: how often each kind of request was
 * sent, how long the middle and the slowest took and how many took over a second, and what was counted of the journal.
 */
final readonly class MinuteReport
{
    /**
     * From how many milliseconds a request is slow.
     */
    private const int SLOW = 1000;

    /**
     * How many parts of the work the report names.
     */
    private const int MOST_PARTS = 60;

    /**
     * @param  array{waits: array<string, list<int>>, refusals: array<string, int>, counts: array<string, string>}  $now
     * @param  array{waits?: array<string, list<int>>, refusals?: array<string, int>, counts?: array<string, string>}  $before
     */
    public function __construct(private array $now, private array $before) {}

    /**
     * How many requests were answered in the play.
     *
     * @param  array<string, mixed>  $played
     */
    private static function requestsIn(array $played): int
    {
        return array_sum(array_map(count(...), $played['waits'] ?? []));
    }

    /**
     * The report as a text for people.
     */
    public function text(): string
    {
        $lines = [
            'Milliseconds of each kind of request, before | now',
            '',
            $this->line('', ['sent', 'middle', 'slowest', 'over 1 s'], ['sent', 'middle', 'slowest', 'over 1 s']),
        ];

        $groups = $this->groups();

        foreach ($groups as $name => [$before, $now]) {
            $lines[] = $this->line($name, self::figuresOf($before), self::figuresOf($now));
        }

        $lines[] = '';

        $answers = ($this->now['refusals'] ?? []) + ($this->before['refusals'] ?? []);

        ksort($answers);

        foreach (array_keys($answers) as $answer) {
            $before = $this->before['refusals'][$answer] ?? 0;
            $now = $this->now['refusals'][$answer] ?? 0;

            $lines[] = sprintf('%-58s %8s | %8s', $answer, $before, $now);
        }

        $lines[] = '';

        foreach ($this->now['counts'] as $count => $value) {
            $lines[] = sprintf('%-58s %8s | %8s', $count, $this->before['counts'][$count] ?? '-', $value);
        }

        $lines[] = sprintf('%-58s %8s | %8s', 'requests', self::requestsIn($this->before), self::requestsIn($this->now));
        $lines[] = sprintf(
            '%-58s %8s | %8s',
            'milliseconds for all of it',
            $this->before['took'] ?? '-',
            $this->now['took'] ?? '-',
        );

        return implode("\n", [...$lines, ...$this->workLines()])."\n";
    }

    /**
     * What the journal did for it: the totals, what one of each kind cost, and what makes up the most of it.
     *
     * @return list<string>
     */
    private function workLines(): array
    {
        $before = $this->before['work'] ?? [];
        $now = $this->now['work'] ?? [];
        $names = array_unique([...array_keys($before), ...array_keys($now)]);

        $isDoneAgain = static fn (string $name): bool => str_starts_with($name, CountWorkProvider::DONE_AGAIN);
        $isPart = static fn (string $name): bool => str_contains($name, ': ') || str_contains($name, ' on ');
        $size = static fn (string $name): int => max($before[$name] ?? 0, $now[$name] ?? 0);

        usort($names, static fn (string $one, string $other): int => $size($other) <=> $size($one) ?: $one <=> $other);

        $lines = ['', 'The work, before | now'];

        foreach (array_filter($names, static fn (string $name): bool => ! $isPart($name)) as $name) {
            $lines[] = self::workLine($name, $before[$name] ?? 0, $now[$name] ?? 0);
        }

        $lines[] = '';
        $lines[] = 'Queries for one, before | now, and how often';

        foreach ($this->kindsIn($names) as $kind) {
            $costs = array_map(
                static fn (array $work): float => ($work["{$kind}: queries"] ?? 0) / max(1, $work["{$kind}: times"] ?? 0),
                [$before, $now],
            );

            $lines[] = sprintf(
                '%-90s %8.1f | %8.1f %8d',
                substr($kind, 0, 90),
                $costs[0],
                $costs[1],
                $now["{$kind}: times"] ?? 0,
            );
        }

        $lines[] = '';
        $lines[] = 'Commands done again, as another changed the same meanwhile, before | now';

        foreach (array_filter($names, $isDoneAgain) as $name) {
            $command = substr($name, strlen(CountWorkProvider::DONE_AGAIN));

            $lines[] = self::workLine($command, $before[$name] ?? 0, $now[$name] ?? 0);
        }

        $lines[] = '';
        $lines[] = 'What most of it was, before | now';

        $isShown = static fn (string $name): bool => $isPart($name)
            && ! $isDoneAgain($name)
            && ! str_ends_with($name, ': times')
            && ! str_ends_with($name, ': queries');

        foreach (array_slice(array_values(array_filter($names, $isShown)), 0, self::MOST_PARTS) as $name) {
            $lines[] = self::workLine($name, $before[$name] ?? 0, $now[$name] ?? 0);
        }

        return $lines;
    }

    /**
     * The kinds of requests, jobs and commands, the one that sent the most queries in all first.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private function kindsIn(array $names): array
    {
        $ends = ': queries';
        $kinds = array_filter($names, static fn (string $name): bool => str_ends_with($name, $ends));

        return array_values(array_map(static fn (string $name): string => substr($name, 0, -strlen($ends)), $kinds));
    }

    private static function workLine(string $name, int $before, int $now): string
    {
        $change = $before === 0 ? '' : sprintf('%+.0f%%', 100 * ($now - $before) / $before);

        return sprintf('%-90s %8d | %8d %7s', substr($name, 0, 90), $before, $now, $change);
    }

    /**
     * The waits of each kind before and now, those of all requests and of all pages first and then the heaviest.
     *
     * @return array<string, array{list<int>, list<int>}>
     */
    private function groups(): array
    {
        $before = $this->before['waits'] ?? [];
        $now = $this->now['waits'];
        $groups = ['all requests' => [array_merge(...array_values($before)), array_merge(...array_values($now))]];
        $kinds = array_keys($now + $before);

        usort($kinds, static fn (string $one, string $other): int => array_sum($now[$other] ?? $before[$other] ?? [])
            <=> array_sum($now[$one] ?? $before[$one] ?? []));

        foreach ($kinds as $kind) {
            $groups[$kind] = [$before[$kind] ?? [], $now[$kind] ?? []];
        }

        return $groups;
    }

    /**
     * How many there were, the middle one, the slowest and how many were slow.
     *
     * @param  list<int>  $waits
     * @return list<int|string>
     */
    private static function figuresOf(array $waits): array
    {
        if ($waits === []) {
            return ['-', '-', '-', '-'];
        }

        sort($waits);

        $slow = array_filter($waits, static fn (int $wait): bool => $wait > self::SLOW);

        return [count($waits), $waits[intdiv(count($waits), 2)], max($waits), count($slow)];
    }

    /**
     * @param  list<int|string>  $before
     * @param  list<int|string>  $now
     */
    private function line(string $name, array $before, array $now): string
    {
        return sprintf('%-44s %6s %7s %8s %9s | %6s %7s %8s %9s', $name, ...$before, ...$now);
    }
}
