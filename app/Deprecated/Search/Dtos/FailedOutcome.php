<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Bus\Contracts\BatchOutcome;
use App\Deprecated\Search\Enums\FailureReason;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SourcePosition;

/**
 * The source could not answer, for a reason safe to show. It carries no hits.
 *
 * @deprecated
 */
final class FailedOutcome extends Dto implements BatchOutcome
{
    public function __construct(public readonly FailureReason $reason) {}

    public function canCarryHits(): bool
    {
        return false;
    }

    public function name(): string
    {
        return 'failed';
    }

    public function isFailure(): bool
    {
        return true;
    }

    public function nextPosition(): SourcePosition|null
    {
        return null;
    }

    public function isLastBatch(): bool
    {
        return false;
    }
}
