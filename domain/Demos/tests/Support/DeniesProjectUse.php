<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Models\Project;

/**
 * A project policy that lets nobody work in a project.
 */
#[DecidesForUsers]
final readonly class DeniesProjectUse
{
    public function use(Actor $actor, Project $project): bool
    {
        return false;
    }

    public function update(Actor $actor, Project $project): bool
    {
        return false;
    }
}
