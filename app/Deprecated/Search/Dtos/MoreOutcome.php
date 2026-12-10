<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Bus\Contracts\BatchOutcome;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SourcePosition;

/**
 * The source certifies that every hit it returned precedes all hits it has left, and seeks on from the next seek.
 *
 * @deprecated
 */
final class MoreOutcome extends Dto implements BatchOutcome
{
    public function __construct(public readonly SourcePosition $nextSeek) {}

    public function canCarryHits(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'more';
    }

    public function isFailure(): bool
    {
        return false;
    }

    public function nextPosition(): SourcePosition
    {
        return $this->nextSeek;
    }

    public function isLastBatch(): bool
    {
        return false;
    }
}
