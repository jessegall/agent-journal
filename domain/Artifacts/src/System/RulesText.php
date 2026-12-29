<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;

/**
 * The rules of a design system as plain lines, with what changed since an earlier text of them.
 */
final readonly class RulesText
{
    /**
     * The most lines of a text that are shown and compared.
     */
    private const int LINE_LIMIT = 600;

    private const string HEADING = '/\A#{1,6}\s+/';

    private const string ITEM = '/\A\s*(?:[-*+]|\d+\.)\s+/';

    /**
     * Each line with what it is; a line that the earlier text lacks is added, one only it has is removed.
     *
     * @param  string  $rules
     * @param  Option<string>  $earlier
     * @return list<array{text: string, type: string, change: Option<string>}>
     */
    public function lines(string $rules, Option $earlier = new None()): array
    {
        $now = $this->split($rules);

        foreach ($earlier as $before) {
            return $this->compared($this->split($before), $now);
        }

        return array_map($this->lineOf(...), $now);
    }

    /**
     * @param  string  $text
     * @return list<string>
     */
    private function split(string $text): array
    {
        $lines = array_values(array_filter(
            array_map(rtrim(...), explode("\n", $text)),
            static fn (string $line): bool => Option::fromValue($line)->isDefined(),
        ));

        return array_slice($lines, 0, self::LINE_LIMIT);
    }

    /**
     * @param  string  $line
     * @param  Option<string>  $change
     * @return array{text: string, type: string, change: Option<string>}
     */
    private function lineOf(string $line, Option $change = new None()): array
    {
        $type = match (true) {
            preg_match(self::HEADING, $line) === 1 => 'heading',
            preg_match(self::ITEM, $line) === 1 => 'item',
            default => 'text',
        };

        $unheaded = MatchRemover::remove(self::HEADING, $line);
        $unlisted = MatchRemover::remove(self::ITEM, $unheaded);
        $text = trim(MatchRemover::remove('/[*`]/', $unlisted));

        return [
            'text' => $text,
            'type' => $type,
            'change' => $change,
        ];
    }

    /**
     * The lines of both, in order, by the longest run of lines they share.
     *
     * @param  list<string>  $before
     * @param  list<string>  $after
     * @return list<array{text: string, type: string, change: Option<string>}>
     */
    private function compared(array $before, array $after): array
    {
        $shared = array_fill(0, count($before) + 1, array_fill(0, count($after) + 1, 0));

        for ($i = count($before) - 1; $i >= 0; $i--) {
            for ($j = count($after) - 1; $j >= 0; $j--) {
                $shared[$i][$j] = $before[$i] === $after[$j]
                    ? $shared[$i + 1][$j + 1] + 1
                    : max($shared[$i + 1][$j], $shared[$i][$j + 1]);
            }
        }

        $lines = [];
        $i = 0;
        $j = 0;

        while ($i < count($before) || $j < count($after)) {
            if ($i < count($before) && $j < count($after) && $before[$i] === $after[$j]) {
                $lines[] = $this->lineOf($after[$j]);

                $i++;
                $j++;
            } elseif ($i < count($before) && ($j === count($after) || $shared[$i + 1][$j] >= $shared[$i][$j + 1])) {
                $lines[] = $this->lineOf($before[$i++], new Some('removed'));
            } else {
                $lines[] = $this->lineOf($after[$j++], new Some('added'));
            }
        }

        return $lines;
    }
}
