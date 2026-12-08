<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

use Carbon\CarbonImmutable;

/**
 * At most this many records a caller asks about, as they stand at a moment.
 */
final readonly class MomentBatchSelection
{
    public function __construct(
        public CarbonImmutable $moment,
        public int $limit,
    ) {}
}
