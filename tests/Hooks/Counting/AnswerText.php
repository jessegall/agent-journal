<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use Illuminate\Support\Str;

/**
 * What came out of a play beside what came out of an earlier one, as lines for people: how many answers there were of each
 * kind and how large, and which requests were answered with another status, another size or other words.
 */
final readonly class AnswerText
{
    /**
     * From which part of its size an answer counts as another size; less is only the length of its numbers and names.
     */
    private const float OTHER_SIZE = 0.05;

    /**
     * How many answers that differ are named at most.
     */
    private const int MOST_NAMED = 20;

    /**
     * @param  array<string, array{status: int, bytes: int, words: string}>  $now
     * @param  array<string, array{status: int, bytes: int, words: string}>  $before  empty without an earlier play
     */
    public function __construct(private array $now, private array $before) {}

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        $lines = [...$this->sizeLines()];

        if ($this->before === []) {
            return $lines;
        }

        $statuses = [];
        $sizes = [];
        $words = 0;

        foreach (array_intersect_key($this->now, $this->before) as $place => $now) {
            $before = $this->before[$place];

            if ($now['status'] !== $before['status']) {
                $statuses[] = sprintf('  %-90s %14d | %14d', $place, $before['status'], $now['status']);
            } elseif (self::isOtherSize($before['bytes'], $now['bytes'])) {
                $sizes[$place] = $now['bytes'] - $before['bytes'];
            } elseif ($now['words'] !== $before['words']) {
                $words++;
            }
        }

        uasort($sizes, static fn (int $one, int $other): int => abs($other) <=> abs($one));

        $named = array_map(
            fn (string $place): string => sprintf(
                '  %-90s %14d | %14d',
                $place,
                $this->before[$place]['bytes'],
                $this->now[$place]['bytes'],
            ),
            array_keys($sizes),
        );

        $onlyBefore = count(array_diff_key($this->before, $this->now));
        $onlyNow = count(array_diff_key($this->now, $this->before));

        return [
            ...$lines,
            '',
            'Answers that differ, before | now',
            sprintf('  with another status: %d', count($statuses)),
            sprintf('  of another size, by more than %d%%: %d', 100 * self::OTHER_SIZE, count($sizes)),
            sprintf('  of the same size with other words: %d', $words),
            sprintf('  only before: %d, only now: %d', $onlyBefore, $onlyNow),
            ...self::named('Another status', $statuses),
            ...self::named('Another size, in bytes', $named),
        ];
    }

    private static function isOtherSize(int $before, int $now): bool
    {
        return abs($now - $before) > self::OTHER_SIZE * max($before, $now);
    }

    /**
     * The first lines under a title, and how many there are more; nothing without any.
     *
     * @param  string  $title
     * @param  list<string>  $lines
     * @return list<string>
     */
    private static function named(string $title, array $lines): array
    {
        if ($lines === []) {
            return [];
        }

        $left = count($lines) - self::MOST_NAMED;

        return [
            '',
            $title,
            ...array_slice($lines, 0, self::MOST_NAMED),
            ...($left > 0 ? ["  … and {$left} more in the JSON"] : []),
        ];
    }

    /**
     * How many answers each kind of request got, and how large one was.
     *
     * @return list<string>
     */
    private function sizeLines(): array
    {
        $now = self::sizesIn($this->now);
        $before = self::sizesIn($this->before);
        $names = array_keys($now + $before);

        usort($names, static fn (string $one, string $other): int => array_sum($now[$other] ?? $before[$other])
            <=> array_sum($now[$one] ?? $before[$one]));

        $lines = ['', 'Bytes of one answer, before | now, and how many there were'];

        foreach ($names as $name) {
            $lines[] = sprintf(
                '  %-90s %14s | %14s %7d',
                $name,
                self::middleOf($before[$name] ?? []),
                self::middleOf($now[$name] ?? []),
                count($now[$name] ?? []),
            );
        }

        return $lines;
    }

    /**
     * The sizes of the answers to each kind of request.
     *
     * @param  array<string, array{status: int, bytes: int, words: string}>  $answers
     * @return array<string, list<int>>
     */
    private static function sizesIn(array $answers): array
    {
        $sizes = [];

        foreach ($answers as $place => $answer) {
            $kind = Str::between($place, ', ', ', ');

            $sizes[$kind][] = $answer['bytes'];
        }

        return $sizes;
    }

    /**
     * The middle one of the sizes, or a dash without any.
     *
     * @param  list<int>  $sizes
     * @return string
     */
    private static function middleOf(array $sizes): string
    {
        if ($sizes === []) {
            return '-';
        }

        sort($sizes);

        return number_format($sizes[intdiv(count($sizes), 2)]);
    }
}
