<?php

declare(strict_types=1);

namespace App\Processes\Data;

final readonly class ReaderRequest
{
    public function __construct(
        public string $projectId,
        public string $shellRequestId,
    ) {}
}
