<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

/**
 * Whether a play may be released: what asks more than the release before, what failed, and PASSED or FAILED.
 */
final readonly class ReplayVerdict
{
    /**
     * From which part more one kind fails, together with the least it has to ask more.
     */
    private const float KIND_SPIKE = 0.10;

    /**
     * From which part more the whole play fails, together with the least it has to ask more.
     */
    private const float ALL_SPIKE = 0.03;

    private const int LEAST_MORE = 2;

    /**
     * From how many more programs a hook fails: one more in each fourth hook. Every agent waits for them at each tool.
     */
    private const float MORE_PROGRAMS = 0.25;

    /**
     * How many lines of code that asked more are named.
     */
    private const int MOST_CODE = 5;

    private const string CODE = 'queries by the code that asked';

    /**
     * @param  array<string, mixed>  $report  what play-minute.php keeps of the play
     * @param  HeldCounts|null  $base  null without anything to compare with
     * @param  array<string, mixed>  $earlier  the report of the version before, empty without one
     * @param  list<string>  $failures  what failed around the play
     */
    public function __construct(
        private array $report,
        private HeldCounts|null $base,
        private array $earlier = [],
        private array $failures = [],
    ) {}

    public function passed(): bool
    {
        return $this->judged()['failures'] === [];
    }

    /**
     * Gives the failures of an isolated before-and-after hook replay.
     *
     * @param  array<string, mixed>  $report
     * @return list<string>
     */
    public static function hookFailures(array $report): array
    {
        $failures = $report['failures'];

        if ($report['baseline'] !== $report['replay']) {
            $failures[] = 'requests, skips or launches changed by hook kind';
        }

        if (($report['facts'] ?? []) !== ($report['replayedFacts'] ?? [])) {
            $failures[] = 'facts or edits changed';
        }

        return $failures;
    }

    /**
     * One line for each kind that asks more or failed, the code behind a failure, and PASSED or FAILED.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        ['failures' => $failures, 'more' => $more] = $this->judged();

        return [
            '',
            ...array_map(static fn (string $line): string => "FAIL  {$line}", $failures),
            ...array_map(static fn (string $line): string => "more  {$line}", $more),
            ...($failures === [] ? [] : $this->codeLines()),
            $failures === [] ? 'PASSED' : 'FAILED',
        ];
    }

    /**
     * @return array{failures: list<string>, more: list<string>}
     */
    private function judged(): array
    {
        $now = HeldCounts::of($this->report);
        $failures = [...$this->failures, ...$this->brokenLines()];
        $more = [];

        if ($this->base === null) {
            return [
                'failures' => [...$failures, 'there are no numbers of a version before to compare with'],
                'more' => $more,
            ];
        }

        foreach ($now->errors as $kind => $count) {
            $before = $this->base->errors[$kind] ?? 0;

            if ($count > $before) {
                $failures[] = "errors, {$kind}: {$before} -> {$count}";
            }
        }

        foreach ($now->all as $name => $count) {
            $before = $this->base->all[$name] ?? 0;

            if ($count <= $before) {
                continue;
            }

            $line = "in all, {$name}: {$before} -> {$count}";

            if (self::isSpike($before, $count, self::ALL_SPIKE)) {
                $failures[] = $line;
            } else {
                $more[] = $line;
            }
        }

        foreach ($now->one as $kind => $measures) {
            [$isSpike, $parts] = $this->judgedKind($kind, $measures);

            if ($parts === []) {
                continue;
            }

            $line = "{$kind}, for one: ".implode(', ', $parts);

            if ($isSpike) {
                $failures[] = $line;
            } else {
                $more[] = $line;
            }
        }

        return [
            'failures' => $failures,
            'more' => $more,
        ];
    }

    /**
     * Whether one of this kind spikes, and what it asks more of.
     *
     * @param  array<string, float>  $measures
     * @return array{bool, list<string>}
     */
    private function judgedKind(string $kind, array $measures): array
    {
        $before = $this->base?->one[$kind] ?? null;
        $isSpike = false;
        $parts = [];

        foreach ($measures as $measure => $count) {
            $was = $before[$measure] ?? 0;

            if ($count <= $was) {
                continue;
            }

            $parts[] = $before === null
                ? sprintf('%s %.1f (new)', $measure, $count)
                : sprintf('%s %.1f -> %.1f', $measure, $was, $count);

            // A kind that is new has nothing to spike against; the whole play holds it.
            $isSpike = $isSpike || ($before !== null && self::isSpikeOf($measure, $was, $count));
        }

        return [$isSpike, $parts];
    }

    /**
     * Whether one of a kind asks too much more of the measure. A release before that did not count it holds nothing.
     */
    private static function isSpikeOf(string $measure, int|float $before, int|float $now): bool
    {
        if ($measure === HeldCounts::PROGRAMS) {
            return $before > 0 && $now - $before >= self::MORE_PROGRAMS;
        }

        return self::isSpike($before, $now, self::KIND_SPIKE);
    }

    private static function isSpike(int|float $before, int|float $now, float $part): bool
    {
        return $now - $before >= self::LEAST_MORE && $now > $before * (1 + $part);
    }

    /**
     * What fails a play whatever the numbers say.
     *
     * @return list<string>
     */
    private function brokenLines(): array
    {
        $lines = [];

        if (($this->report['work'][WorkCounts::TOTALS]['requests answered'] ?? 0) === 0) {
            $lines[] = 'the journal counted no request, so nothing was played';
        }

        foreach (array_keys($this->report['refusals'] ?? []) as $refusal) {
            if (str_starts_with($refusal, 'start ')) {
                // The reason may hold words of the recording; the report above has it.
                $lines[] = 'a start failed: '.preg_replace('/ {2,}/', ' ', explode(':', $refusal)[0]);
            }
        }

        foreach ($this->report['missingHooks'] ?? [] as $hook) {
            $lines[] = "a kind of hook of the recording never came: {$hook}";
        }

        return $lines;
    }

    /**
     * The lines of code that asked the most queries more than in the version before.
     *
     * @return list<string>
     */
    private function codeLines(): array
    {
        $before = $this->earlier['work'][self::CODE] ?? [];

        if ($before === []) {
            return [];
        }

        $more = [];

        foreach ($this->report['work'][self::CODE] ?? [] as $code => $count) {
            if ($count > ($before[$code] ?? 0)) {
                $more[$code] = $count - ($before[$code] ?? 0);
            }
        }

        arsort($more);

        return array_map(
            static fn (string $code, int $count): string => "code  +{$count} {$code}",
            array_keys(array_slice($more, 0, self::MOST_CODE)),
            array_values(array_slice($more, 0, self::MOST_CODE)),
        );
    }
}
