<?php

declare(strict_types=1);

namespace App\Records\Data;

use DateTimeImmutable;
use Spatie\LaravelData\Dto;

/**
 * When a record started, and when it finished once it has; a record still running has no finish.
 */
final class SummaryPeriod extends Dto
{
    public function __construct(
        public readonly DateTimeImmutable $startedAt,
        public readonly DateTimeImmutable|null $finishedAt = null,
    ) {}
}
