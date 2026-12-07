<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Data\CloneProgressData;
use App\Projects\Dtos\Support\CloneAccess;

interface ProjectCloneAccess
{
    public function isActive(string $operationId, string $generation): bool;

    public function authorization(string $operationId, string $generation): CloneAccess;

    public function publish(string $operationId, string $generation, CloneProgressData $progress): void;
}
