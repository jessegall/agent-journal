<?php

declare(strict_types=1);

namespace App\Projects\Dtos\Support;

final readonly class ProjectCloneRequest
{
    public function __construct(
        public string $exportId,
        public string $operationId,
        public string $generation,
    ) {}
}
