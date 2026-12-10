<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Support\Reads\Dtos;

use App\Deprecated\Processes\Enums\OutputStream;
use Spatie\LaravelData\Dto;

/**
 * How far a segment's stream is stored: the byte offset after its last committed chunk.
 *
 * @deprecated
 */
final class OutputPosition extends Dto
{
    public function __construct(public readonly OutputStream $stream, public readonly int $offset) {}
}
