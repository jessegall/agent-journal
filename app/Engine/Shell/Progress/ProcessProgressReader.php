<?php

declare(strict_types=1);

namespace App\Engine\Shell\Progress;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use App\Engine\Shell\Contracts\ProgressFormat;
use App\Engine\Shell\Dto\ProcessProgress;

/**
 * Reads how far a command is from what it printed. The sequence terminals know for it (OSC 9;4) counts first, as only a
 * command that means it prints that. A number in ordinary text never counts: it has to rise.
 */
final readonly class ProcessProgressReader
{
    /**
     * The sequence with its state and percentage, closed by a bell or a string terminator.
     */
    private const string SEQUENCE = '/\x1b\]9;4;(\d)(?:;(\d{1,3}))?(?:\x07|\x1b\\\\)/';

    /**
     * The same sequence, with the end of its line when nothing else stands on it.
     */
    private const string SEQUENCE_WITH_LINE = '/(?:^(?:\x1b\]9;4;[\d;]*(?:\x07|\x1b\\\\))+\R)|\x1b\]9;4;[\d;]*(?:\x07|\x1b\\\\)/m';

    /**
     * The states of the sequence that come with a percentage: at work, failed and paused.
     */
    private const array STATES_WITH_PERCENTAGE = ['1', '2', '4'];

    /**
     * The state of a program that waits, when it comes without a percentage; with one it pauses a bar.
     */
    private const string STATE_WAITING = '4';

    /**
     * The state that takes the bar away.
     */
    private const string STATE_GONE = '0';

    /**
     * How many readings that rise it takes to be sure that a number says how far the command is.
     */
    private const int FEWEST_READINGS = 2;

    /**
     * How far the command is; none for one that does not say.
     *
     * @param  string  $output
     * @return Option<ProcessProgress>
     */
    public function progressIn(string $output): Option
    {
        preg_match_all(self::SEQUENCE, $output, $sequences, PREG_SET_ORDER);

        if (array_any($sequences, self::hasPercentage(...))) {
            return self::progressOfSequences($sequences);
        }

        $lines = preg_split('/[\r\n]+/', self::workOf($output), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (self::formats() as $format) {
            $percentages = $format->percentagesIn($lines);

            if (count(array_unique($percentages)) >= self::FEWEST_READINGS && self::hasRisen($percentages)) {
                return new Some(self::progressOf($percentages));
            }
        }

        return new None();
    }

    /**
     * The sequence that says how far work is, for output the journal writes itself.
     */
    public static function sequenceOf(int $percentage): string
    {
        return "\e]9;4;1;{$percentage}\x07";
    }

    /**
     * Whether the last sequence says the program waits for something elsewhere; none for output without a sequence.
     *
     * @param  string  $output
     * @return Option<bool>
     */
    public function waitIn(string $output): Option
    {
        preg_match_all(self::SEQUENCE, $output, $sequences, PREG_SET_ORDER);

        return Option::given(array_last($sequences))->map(self::isWait(...));
    }

    /**
     * The output without the sequences and the lines that hold nothing else, for who reads it.
     */
    public function withoutSequences(string $output): string
    {
        return MatchRemover::remove(self::SEQUENCE_WITH_LINE, $output);
    }

    /**
     * What the sequences say; none once the last one takes the bar away, or when none knows how far the command is.
     *
     * @param  list<array<int, string>>  $sequences
     * @return Option<ProcessProgress>
     */
    private static function progressOfSequences(array $sequences): Option
    {
        $percentages = [];

        foreach (array_filter($sequences, self::hasPercentage(...)) as $sequence) {
            $percentages[] = min(100, (int) $sequence[2]);
        }

        if (array_last($sequences)[1] === self::STATE_GONE) {
            return new None();
        }

        return new Some(self::progressOf($percentages));
    }

    /**
     * Whether the sequence says how far the command is.
     *
     * @param  array<int, string>  $sequence
     * @return bool
     */
    private static function hasPercentage(array $sequence): bool
    {
        return in_array($sequence[1], self::STATES_WITH_PERCENTAGE, strict: true) && isset($sequence[2]);
    }

    /**
     * Whether the sequence says the program waits.
     *
     * @param  array<int, string>  $sequence
     * @return bool
     */
    private static function isWait(array $sequence): bool
    {
        return $sequence[1] === self::STATE_WAITING && ! isset($sequence[2]);
    }

    /**
     * The output of the work alone: without what was printed while it waited, and without anything before it went on for
     * the first time.
     */
    private static function workOf(string $output): string
    {
        preg_match_all(self::SEQUENCE, $output, $sequences, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $pieces = [];
        $from = 0;
        $isWaiting = false;
        $hasBegun = false;

        foreach ($sequences as $sequence) {
            [$found, $at] = $sequence[0];
            $pieces = [...$pieces, ...self::outputBetween($isWaiting, $output, $from, $at)];
            $waits = $sequence[1][0] === self::STATE_WAITING && ! isset($sequence[2]);

            if ($isWaiting && ! $waits && ! $hasBegun) {
                $pieces = [];
                $hasBegun = true;
            }

            $isWaiting = $waits;
            $from = $at + strlen($found);
        }

        if (! $isWaiting) {
            return implode([...$pieces, substr($output, $from)]);
        }

        $sinceWorking = $hasBegun ? $pieces : [];

        return implode($sinceWorking);
    }

    /**
     * The ways to print it, the surest first.
     *
     * @return list<ProgressFormat>
     */
    private static function formats(): array
    {
        return [new PercentageLineFormat(), new CountLineFormat()];
    }

    /**
     * Whether a reading is higher than the one before it.
     *
     * @param  list<int>  $percentages
     * @return bool
     */
    private static function hasRisen(array $percentages): bool
    {
        foreach (array_slice($percentages, 1) as $before => $percentage) {
            if ($percentage > $percentages[$before]) {
                return true;
            }
        }

        return false;
    }

    /**
     * How far the readings came. One far below the highest begins a next step; one a little below it only came late, from
     * work that goes on side by side.
     *
     * @param  list<int>  $percentages
     * @return ProcessProgress
     */
    private static function progressOf(array $percentages): ProcessProgress
    {
        $highest = 0;
        $step = 1;

        foreach ($percentages as $percentage) {
            if ($percentage * 2 < $highest) {
                $highest = 0;
                $step++;
            }

            $highest = max($highest, $percentage);
        }

        return new ProcessProgress($highest, $step);
    }

    /**
     * The output between two places, none while it is waiting.
     *
     * @param  bool  $isWaiting
     * @param  string  $output
     * @param  int  $from
     * @param  int  $at
     * @return list<string>
     */
    private static function outputBetween(bool $isWaiting, string $output, int $from, int $at): array
    {
        if ($isWaiting) {
            return [];
        }

        return [substr($output, $from, $at - $from)];
    }
}
