<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp;

use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use Override;

/**
 * What an agent has that works in no copy of a project: nothing to keep and nothing to remove.
 */
final readonly class NoCopy implements AgentCopy
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reasonsToKeep(array $lostFiles): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function remove(array $lostFiles): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeByForce(): void {}
}
