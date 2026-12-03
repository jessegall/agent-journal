<?php

declare(strict_types=1);

namespace App\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How a turn's run ended: cleanly, with no failure, or failed with the last line its program printed, which says why.
 */
final class RunExit extends Dto
{
    private function __construct(
        public readonly string|null $failure,
    ) {}

    public static function clean(): self
    {
        return new self(null);
    }

    public static function failed(string $failure): self
    {
        return new self($failure);
    }
}
