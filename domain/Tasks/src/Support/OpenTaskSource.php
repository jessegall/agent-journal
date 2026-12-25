<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use Domain\Core\Agents\Contracts\OpenWorkSource;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Tells which agents have a task that is not done yet.
 */
final readonly class OpenTaskSource implements OpenWorkSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsWithOpenWork(array $actorIds): array
    {
        return Task::query()->notEnded()->heldByAnyOf($actorIds)->holderIds()
            ->toBase()
            ->pluck('holder_actor_id')
            ->values()
            ->all();
    }
}
