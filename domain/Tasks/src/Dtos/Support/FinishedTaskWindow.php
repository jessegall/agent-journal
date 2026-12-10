<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos\Support;

use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;

/**
 * The tasks finished since a moment, read one page at a time.
 *
 * @deprecated
 */
final readonly class FinishedTaskWindow
{
    public function __construct(
        public CarbonImmutable $since,
        public RecordPage $page,
    ) {}
}
