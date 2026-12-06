<?php

declare(strict_types=1);

namespace App\Records\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How far a record got, as a count of finished steps out of all of them.
 */
final class SummaryProgress extends Dto
{
    public function __construct(public readonly int $finished, public readonly int $total) {}

    public static function forCounts(int $finished, int $total): self|null
    {
        if ($finished === 0 && $total === 0) {
            return null;
        }

        return new self($finished, $total);
    }
}
