<?php

declare(strict_types=1);

namespace Tests\Hooks;

use Tests\Hooks\Counting\AnswerText;
use Tests\Hooks\Counting\WorkText;

/**
 * The report of a played recording, beside that of an earlier version: all the work it took, what came out of it, and how
 * long the requests took.
 */
final readonly class MinuteReport
{
    /**
     * From how many milliseconds a request is slow.
     */
    private const int SLOW = 1000;

    /**
     * @param  array<string, mixed>  $now  what play-minute.php keeps of a play
     * @param  array<string, mixed>  $before  empty without an earlier play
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
     * The report as a text for people: the work first, then what came out of it, and last how long it took.
     */
    public function text(): string
    {
        return implode("\n", [
            ...$this->headLines(),
            ...new WorkText(self::workOf($this->now), self::workOf($this->before))->lines(),
            ...new AnswerText($this->now['answers'] ?? [], $this->before['answers'] ?? [])->lines(),
            ...$this->countLines(),
            ...$this->waitLines(),
        ])."\n";
    }

    /**
     * What was counted of the play by group; nothing of a report from before there were groups.
     *
     * @param  array<string, mixed>  $played
     * @return array<string, array<string, mixed>>
     */
    private static function workOf(array $played): array
    {
        return array_filter($played['work'] ?? [], is_array(...));
    }

    /**
     * @return list<string>
     */
    private function headLines(): array
    {
        $requests = array_map(self::requestsIn(...), [$this->before, $this->now]);

        return [
            'What the journal did for a recording. A busy machine changes the times at the end, and hardly the work.',
            '',
            $this->before === []
                ? "{$requests[1]} requests were answered."
                : "{$requests[0]} requests were answered before, {$requests[1]} now.",
        ];
    }

    /**
     * What the scripts around the play counted, and the answers that were no good ones.
     *
     * @return list<string>
     */
    private function countLines(): array
    {
        $lines = ['', 'Seen from outside, before | now'];

        foreach ($this->now['counts'] as $count => $value) {
            $lines[] = sprintf('  %-90s %14s | %14s', $count, $this->before['counts'][$count] ?? '-', $value);
        }

        $refusals = ($this->now['refusals'] ?? []) + ($this->before['refusals'] ?? []);

        ksort($refusals);

        $lines = [...$lines, '', 'Requests that were refused or got no answer, before | now'];

        foreach (array_keys($refusals) as $refusal) {
            $before = $this->before['refusals'][$refusal] ?? 0;
            $now = $this->now['refusals'][$refusal] ?? 0;

            $lines[] = sprintf('  %-90s %14d | %14d', $refusal, $before, $now);
        }

        return $lines;
    }

    /**
     * How long each kind of request took, which a busy machine changes.
     *
     * @return list<string>
     */
    private function waitLines(): array
    {
        $figures = ['sent', 'middle', 'slowest', 'over 1 s'];

        $lines = [
            '',
            'Milliseconds of each kind of request, before | now',
            $this->line('', $figures, $figures),
        ];

        foreach ($this->groups() as $name => [$before, $now]) {
            $lines[] = $this->line($name, self::figuresOf($before), self::figuresOf($now));
        }

        $lines[] = sprintf(
            '%-44s %33s | %33s',
            'all of it',
            $this->before['took'] ?? '-',
            $this->now['took'] ?? '-',
        );

        return $lines;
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
