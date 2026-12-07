<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Data\CloneProgressData;
use App\Projects\Dtos\Support\CloneAccess;

interface ProjectCloneAccess
{
    /**
     * Whether the clone of this operation and generation is still the one wanted.
     */
    public function isActive(string $operationId, string $generation): bool;

    /**
     * The access the clone of this operation and generation runs with.
     */
    public function authorization(string $operationId, string $generation): CloneAccess;

    /**
     * Passes on how far the clone of this operation and generation has come.
     */
    public function publish(string $operationId, string $generation, CloneProgressData $progress): void;
}
