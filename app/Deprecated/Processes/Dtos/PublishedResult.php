<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\ResultOutcome;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * A current result receipt as another domain reads it: the receipt and run ids, the segment's operation, its outcome and
 * when it was published.
 *
 * @deprecated
 */
final class PublishedResult extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $receiptId,
        #[Ulid]
        public readonly string $runId,
        public readonly string $operation,
        public readonly ResultOutcome $outcome,
        public readonly CarbonImmutable $publishedAt,
    ) {}
}
