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
     * @param  array{waits: array<string, list<int>>, refusals: array<string, int>, counts: array<string, string>}  $now
     * @param  array{waits?: array<string, list<int>>, refusals?: array<string, int>, counts?: array<string, string>}  $before
     */
    public function __construct(private array $now, private array $before) {}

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

        return implode("\n", $lines)."\n";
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
