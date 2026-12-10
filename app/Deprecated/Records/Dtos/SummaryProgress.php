<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How far a record got, as a count of finished steps out of all of them.
 *
 * @deprecated
 */
final class SummaryProgress extends Dto
{
    public function __construct(public readonly int $finished, public readonly int $total) {}

    public static function forCounts(int $finished, int $total): self|null
    {
        if (self::hasNoProgress($finished, $total)) {
            return null;
        }

        return new self($finished, $total);
    }

    private static function hasNoProgress(int $finished, int $total): bool
    {
        return $finished === 0 && $total === 0;
    }
}
