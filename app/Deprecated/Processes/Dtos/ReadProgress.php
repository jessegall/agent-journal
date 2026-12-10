<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How far a check says it got: completed steps and the total, or no total, which keeps progress indeterminate.
 *
 * @deprecated
 */
final class ReadProgress extends Dto
{
    public function __construct(
        public readonly int $completed,
        public readonly int|null $total = null,
    ) {}

    public static function none(): self
    {
        return new self(0);
    }

    public function isPastItsTotal(): bool
    {
        return $this->total !== null && $this->completed > $this->total;
    }
}
