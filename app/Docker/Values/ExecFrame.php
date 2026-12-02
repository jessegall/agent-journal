<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * One frame of an attached exec's output: which stream it came from (1 out, 2 error) and its bytes.
 */
final readonly class ExecFrame
{
    private const int STANDARD_ERROR = 2;

    public function __construct(public int $stream, public string $bytes) {}

    public function isStandardError(): bool
    {
        return $this->stream === self::STANDARD_ERROR;
    }
}
