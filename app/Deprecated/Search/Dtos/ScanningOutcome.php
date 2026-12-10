<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use App\Deprecated\Bus\Contracts\BatchOutcome;
use Spatie\LaravelData\Dto;
use App\Deprecated\Search\Dtos\SourcePosition;

/**
 * The source has no hit it can publish yet and scans on from the next work position, which moved forward even when
 * this batch found nothing. It carries no hits.
 *
 * @deprecated
 */
final class ScanningOutcome extends Dto implements BatchOutcome
{
    public function __construct(public readonly SourcePosition $nextWork) {}

    public function canCarryHits(): bool
    {
        return false;
    }

    public function name(): string
    {
        return 'scanning';
    }

    public function isFailure(): bool
    {
        return false;
    }

    public function nextPosition(): SourcePosition
    {
        return $this->nextWork;
    }

    public function isLastBatch(): bool
    {
        return false;
    }
}
