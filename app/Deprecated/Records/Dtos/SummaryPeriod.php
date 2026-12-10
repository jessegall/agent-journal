<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use DateTimeImmutable;
use Spatie\LaravelData\Dto;

/**
 * When a record started, and when it finished once it has; a record still running has no finish.
 *
 * @deprecated
 */
final class SummaryPeriod extends Dto
{
    public function __construct(
        public readonly DateTimeImmutable $startedAt,
        public readonly DateTimeImmutable|null $finishedAt = null,
    ) {}
}
