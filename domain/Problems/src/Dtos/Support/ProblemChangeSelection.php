<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos\Support;

use App\Support\Resolver\RecordPage;

/**
 * The changes after a sequence, one page of them.
 */
final readonly class ProblemChangeSelection
{
    public function __construct(
        public int $sequence,
        public RecordPage $page,
    ) {}
}
