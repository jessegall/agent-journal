<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Data;

use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class ProjectCommandInput extends Data implements RoutineData
{
    public function __construct(
        public readonly string $operationId,
        public readonly string $exportId,
        public readonly string $relativePath,
        public readonly string|null $credentialGeneration,
    ) {}

    public function isClone(): bool
    {
        return $this->credentialGeneration !== null;
    }
}
