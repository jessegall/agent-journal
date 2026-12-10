<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A masked piece of a turn's thinking, numbered in the order the provider wrote it.
 *
 * @deprecated
 */
final class ThinkingBatch extends Dto
{
    public function __construct(
        public readonly int $sequence,
        public readonly string $text,
    ) {}
}
