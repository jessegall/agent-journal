<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How a turn's run ended: cleanly, with no failure, or failed with the last line its driver printed, which says why.
 *
 * @deprecated
 */
final class RunExit extends Dto
{
    private function __construct(
        public readonly string|null $failure = null,
    ) {}

    public static function clean(): self
    {
        return new self();
    }

    public static function failed(string $failure): self
    {
        return new self($failure);
    }
}
