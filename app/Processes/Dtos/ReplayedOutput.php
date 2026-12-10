<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Data\ReaderCheckpoint;
use Spatie\LaravelData\Dto;

/**
 * A reader replayed over a segment's stored output: where it stopped reading each stream, and what it made of it.
 *
 * @deprecated
 */
final class ReplayedOutput extends Dto
{
    public function __construct(public readonly ReaderCheckpoint $consumed, public readonly ReaderResult $result) {}
}
