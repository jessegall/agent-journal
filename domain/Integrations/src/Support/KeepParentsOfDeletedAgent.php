<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\DeletedAgentExtension;
use Domain\Integrations\Commands\KeepAgentParent\KeepAgentParentCommand;
use Override;

/**
 * Keeps the parents a deletion takes away, so the list of a parent holds after that parent is gone.
 */
final readonly class KeepParentsOfDeletedAgent implements DeletedAgentExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandsFor(string $actorId, array $childActorIds, Option $parentActorId = new None()): array
    {
        $commands = array_map(
            static fn (string $childActorId): KeepAgentParentCommand => new KeepAgentParentCommand(
                $childActorId,
                $actorId,
            ),
            $childActorIds,
        );

        foreach ($parentActorId as $parent) {
            $commands[] = new KeepAgentParentCommand($actorId, $parent);
        }

        return $commands;
    }
}
