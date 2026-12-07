<?php

declare(strict_types=1);

namespace App\Processes\Data;

use Spatie\LaravelData\Data;

final class ResultSource extends Data
{
    public function __construct(
        public readonly string $segmentRunId,
        public readonly string $readerRevisionId,
        public readonly string $ruleRevisionId,
    ) {}
}
