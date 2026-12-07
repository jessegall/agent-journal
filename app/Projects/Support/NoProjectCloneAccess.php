<?php

declare(strict_types=1);

namespace App\Projects\Support;

use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Projects\Contracts\ProjectCloneAccess;
use App\Projects\Data\CloneProgressData;
use App\Projects\Dtos\Support\CloneAccess;

final readonly class NoProjectCloneAccess implements ProjectCloneAccess
{
    public function isActive(string $operationId, string $generation): bool
    {
        return false;
    }

    public function authorization(string $operationId, string $generation): CloneAccess
    {
        throw RoutineActionFailed::withCode('github_clone_unavailable');
    }

    public function publish(string $operationId, string $generation, CloneProgressData $progress): void {}
}
