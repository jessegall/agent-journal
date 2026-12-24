<?php

declare(strict_types=1);

namespace App\Engine\Shell\Progress;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProgressFormat;

/**
 * Reads how far a command is from the end of what it printed. The sequence terminals know for it counts first (OSC 9;4),
 * as only a command that means it prints that. A number in ordinary text never counts: it has to rise.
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
     * How many of the last lines are looked at.
     */
    private const int LINES_LIMIT = 400;

    /**
     * How many readings that rise it takes to be sure that a number says how far the command is.
     */
    private const int FEWEST_READINGS = 2;

    /**
     * How far the command is, in whole percent; none for one that does not say.
     *
     * @param  string  $output
     * @return Option<int>
     */
    public function percentageOf(string $output): Option
    {
        if (preg_match_all(self::SEQUENCE, $output, $sequences, PREG_SET_ORDER) > 0) {
            return self::percentageOfSequence(array_last($sequences));
        }

        $lines = array_slice(preg_split('/[\r\n]+/', $output, flags: PREG_SPLIT_NO_EMPTY) ?: [], -self::LINES_LIMIT);

        foreach (self::formats() as $format) {
            $rising = self::lastRiseOf($format->percentagesIn($lines));

            if (count(array_unique($rising)) >= self::FEWEST_READINGS) {
                return new Some((int) array_last($rising));
            }
        }

        return new None();
    }

    /**
     * The output without the sequences, for who reads it.
     */
    public function withoutSequences(string $output): string
    {
        return (string) preg_replace(self::SEQUENCE, '', $output);
    }

    /**
     * What the sequence says; none for one that takes the bar away or does not know how far it is.
     *
     * @param  array<int, string>  $sequence
     * @return Option<int>
     */
    private static function percentageOfSequence(array $sequence): Option
    {
        $isKnown = in_array($sequence[1], self::STATES_WITH_PERCENTAGE, strict: true) && isset($sequence[2]);

        if (! $isKnown) {
            return new None();
        }

        return new Some(min(100, (int) $sequence[2]));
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
     * The readings since the last time they went back, as a next step of a command starts again.
     *
     * @param  list<int>  $percentages
     * @return list<int>
     */
    private static function lastRiseOf(array $percentages): array
    {
        $rise = [];

        foreach ($percentages as $percentage) {
            if ($rise !== [] && $percentage < array_last($rise)) {
                $rise = [];
            }

            $rise[] = $percentage;
        }

        return $rise;
    }
}
