<?php

declare(strict_types=1);

namespace App\Engine\Shell\Progress;

use App\Engine\Shell\Contracts\ProgressFormat;
use Override;

/**
 * A percentage that opens or closes a line, as pytest, PHPUnit, PHPStan, CMake and Gradle print it.
 */
final readonly class PercentageLineFormat implements ProgressFormat
{
    private const string OPENING = '/^\s*[\[(<]?[^\w%]*(\d{1,3})%/';

    private const string CLOSING = '/(?:^|[\s\[(])(\d{1,3})%[\])]?\s*$/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function percentagesIn(array $lines): array
    {
        $percentages = [];

        foreach ($lines as $line) {
            $isFound = preg_match(self::OPENING, $line, $found) === 1 || preg_match(self::CLOSING, $line, $found) === 1;

            if ($isFound && (int) $found[1] <= 100) {
                $percentages[] = (int) $found[1];
            }
        }

        return $percentages;
    }
}
