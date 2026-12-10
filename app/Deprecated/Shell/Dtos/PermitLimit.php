<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use Spatie\LaravelData\Dto;

/**
 * How much one evidence sample may capture and run, and how long its permit stays usable.
 *
 * @deprecated
 */
final class PermitLimit extends Dto
{
    public function __construct(
        public readonly int $byteCap,
        public readonly int $secondsCap,
        public readonly int $minutesValid,
    ) {}

    /**
     * The limits an owner's approval of a request's sample gives.
     */
    public static function forSample(): self
    {
        return new self(104_857_600, 600, 60);
    }
}
