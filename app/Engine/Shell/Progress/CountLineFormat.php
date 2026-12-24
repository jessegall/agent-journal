<?php

declare(strict_types=1);

namespace App\Engine\Shell\Progress;

use App\Engine\Shell\Contracts\ProgressFormat;
use Override;

/**
 * A count of steps out of a fixed number that opens a line or stands in brackets, as Ninja, Docker and npm print it. Only
 * the counts with the total of the last one belong to what the command does now.
 */
final readonly class CountLineFormat implements ProgressFormat
{
    private const string COUNT = '~(?:^\s*|[\[(]\s*)(\d{1,7})\s*(?:/|of)\s*(\d{1,7})(?=[\s\])]|$)~';

    /**
     * The fewest steps a count says something about.
     */
    private const int FEWEST_STEPS = 3;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function percentagesIn(array $lines): array
    {
        $percentages = [];
        $lastTotal = 0;

        foreach ($lines as $line) {
            if (preg_match(self::COUNT, $line, $found) !== 1) {
                continue;
            }

            [$count, $total] = [(int) $found[1], (int) $found[2]];

            if ($total < self::FEWEST_STEPS || $count > $total) {
                continue;
            }

            if ($total !== $lastTotal) {
                $percentages = [];
                $lastTotal = $total;
            }

            $percentages[] = intdiv($count * 100, $total);
        }

        return $percentages;
    }
}
