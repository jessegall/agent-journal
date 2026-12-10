<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Support\Docker\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One frame of an attached exec's output: which stream it came from (1 out, 2 error) and its bytes.
 *
 * @deprecated
 */
final class ExecFrame extends Dto
{
    private const int STANDARD_ERROR = 2;

    public function __construct(public readonly int $stream, public readonly string $bytes) {}

    public function isStandardError(): bool
    {
        return $this->stream === self::STANDARD_ERROR;
    }
}
