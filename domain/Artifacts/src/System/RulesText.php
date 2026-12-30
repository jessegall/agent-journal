<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Domain\Artifacts\Enums\RulesFault;

/**
 * The rules of a design system as plain lines, with what changed since an earlier text of them.
 */
final readonly class RulesText
{
    /**
     * The most lines, empty ones not counted, that rules hold.
     */
    public const int LINE_LIMIT = 600;

    /**
     * The most bytes that rules hold.
     */
    public const int BYTE_LIMIT = 48 * 1024;

    /**
     * A character nobody sees or one that turns the direction of the words. A variation selector stays after a symbol.
     */
    private const string UNSEEN = '/[\x{00}-\x{08}\x{0B}\x{0C}\x{0E}-\x{1F}\x{7F}-\x{9F}\p{Cf}\p{Co}\p{Zl}\p{Zp}\x{034F}\x{115F}\x{1160}'
        .'\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{2800}\x{3164}\x{FFA0}\x{FE00}-\x{FE0D}\x{E0100}-\x{E01EF}]'
        .'|(?<![\p{So}0-9#*])[\x{FE0E}\x{FE0F}]/u';

    private const string BYTE_ORDER_MARK = "\u{FEFF}";

    private const string HEADING = '/\A#{1,6}\s+/';

    private const string ITEM = '/\A\s*(?:[-*+]|\d+\.)\s+/';

    /**
     * Why the text is not taken as rules; none when it is.
     *
     * @param  string  $rules
     * @return Option<RulesFault>
     */
    public function faultIn(string $rules): Option
    {
        $fault = match (true) {
            strlen($rules) > self::BYTE_LIMIT => RulesFault::TooLarge,
            ! mb_check_encoding($rules, 'UTF-8') => RulesFault::NotUtf8,
            preg_match(self::UNSEEN, $this->withoutMark($rules)) === 1 => RulesFault::Hidden,
            count($this->filled($rules)) > self::LINE_LIMIT => RulesFault::TooManyLines,
            default => null,
        };

        return Option::fromValue($fault);
    }

    /**
     * Each line with what it is; a line that the earlier text lacks is added, one only it has is removed.
     *
     * @param  Option<string>  $rules
     * @param  Option<string>  $earlier
     * @return list<array{text: string, type: string, change: Option<string>}>
     */
    public function lines(Option $rules = new None(), Option $earlier = new None()): array
    {
        $now = $rules->map($this->split(...))->getOrElse([]);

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
        return array_slice($this->filled($this->withoutMark($text)), 0, self::LINE_LIMIT);
    }

    /**
     * The lines that hold something.
     *
     * @param  string  $text
     * @return list<string>
     */
    private function filled(string $text): array
    {
        return array_values(array_filter(
            array_map(rtrim(...), explode("\n", $text)),
            static fn (string $line): bool => Option::fromValue($line)->isDefined(),
        ));
    }

    /**
     * The text without the mark some editors write before it.
     */
    private function withoutMark(string $text): string
    {
        if (str_starts_with($text, self::BYTE_ORDER_MARK)) {
            return substr($text, strlen(self::BYTE_ORDER_MARK));
        }

        return $text;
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
                $shared[$i][$j] = $this->sharedFrom($before, $i, $after, $j, $shared);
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

    /**
     * The length of the shared lines from this place.
     *
     * @param  list<string>  $before
     * @param  int  $i
     * @param  list<string>  $after
     * @param  int  $j
     * @param  array<int, array<int, int>>  $shared
     * @return int
     */
    private function sharedFrom(array $before, int $i, array $after, int $j, array $shared): int
    {
        if ($before[$i] === $after[$j]) {
            return $shared[$i + 1][$j + 1] + 1;
        }

        return max($shared[$i + 1][$j], $shared[$i][$j + 1]);
    }
}
