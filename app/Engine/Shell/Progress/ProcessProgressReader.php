<?php

declare(strict_types=1);

namespace App\Engine\Shell\Progress;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * The states of the sequence that come with a percentage: at work, failed and paused.
     */
    private const array STATES_WITH_PERCENTAGE = ['1', '2', '4'];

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
        if (preg_match_all(self::SEQUENCE, $output, $sequences, PREG_SET_ORDER) > 0) {
            return self::progressOfSequences($sequences);
        }

        $lines = preg_split('/[\r\n]+/', $output, flags: PREG_SPLIT_NO_EMPTY) ?: [];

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
     * The output without the sequences, for who reads it.
     */
    public function withoutSequences(string $output): string
    {
        return (string) preg_replace(self::SEQUENCE, '', $output);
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

        foreach ($sequences as $sequence) {
            if (in_array($sequence[1], self::STATES_WITH_PERCENTAGE, strict: true) && isset($sequence[2])) {
                $percentages[] = min(100, (int) $sequence[2]);
            }
        }

        if ($percentages === [] || array_last($sequences)[1] === self::STATE_GONE) {
            return new None();
        }

        return new Some(self::progressOf($percentages));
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
}
