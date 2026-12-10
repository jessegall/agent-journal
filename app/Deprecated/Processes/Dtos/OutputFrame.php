<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\OutputStream;
use Spatie\LaravelData\Dto;

/**
 * Committed bytes of one stream at their offset, as a reader receives them.
 *
 * @deprecated
 */
final class OutputFrame extends Dto
{
    public function __construct(
        public readonly OutputStream $stream,
        public readonly int $offset,
        public readonly string $bytes,
    ) {}

    public function end(): int
    {
        return $this->offset + strlen($this->bytes);
    }
}
