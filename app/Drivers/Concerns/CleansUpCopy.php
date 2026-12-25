<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Engine\Drivers\CleanUp\CleanUpAnswer;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use Override;

/**
 * Cleans up after an agent that leaves nothing but its copy of the project, as on a user's machine, where the programs
 * and containers of an agent that is gone are ended by themselves.
 */
trait CleansUpCopy
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canCleanUp(string $actorId, AgentCopy $copy, array $lostFiles = []): CleanUpAnswer
    {
        return new CleanUpAnswer($copy->reasonsToKeep($lostFiles));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cleanUp(string $actorId, AgentCopy $copy, array $lostFiles = []): void
    {
        $this->canCleanUp($actorId, $copy, $lostFiles)->assertYes();

        $copy->remove($lostFiles);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forceCleanUp(string $actorId, AgentCopy $copy): void
    {
        $copy->removeByForce();
    }
}
