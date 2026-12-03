<?php

declare(strict_types=1);

namespace App\Processes\Support\Reads\Data;

use App\Processes\Enums\OutputStream;
use Spatie\LaravelData\Dto;

/**
 * How far a part's stream is stored: the byte offset after its last committed chunk.
 */
final class OutputPosition extends Dto
{
    public function __construct(public readonly OutputStream $stream, public readonly int $offset) {}
}
