<?php

declare(strict_types=1);

namespace App\Docker\Values;

use App\Processes\Enums\OutputStream;

/**
 * One frame of an attached exec's stream: the bytes one of its output streams wrote.
 */
final readonly class ExecFrame
{
    public function __construct(public OutputStream $stream, public string $bytes) {}
}
