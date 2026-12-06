<?php

declare(strict_types=1);

namespace App\Processes\Data;

final readonly class ResultSource
{
    public function __construct(
        public string $segmentRunId,
        public string $readerRevisionId,
        public string $ruleRevisionId,
    ) {}
}
