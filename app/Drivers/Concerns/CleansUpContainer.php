<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\Contracts\DriverLauncher;
use Override;

/**
 * Cleans up after an agent in a container of the journal: the container goes first, so nothing uses the copy any more.
 *
 * @property-read DriverLauncher $launcher
 */
trait CleansUpContainer
{
    use CleansUpCopy;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cleanUp(string $actorId, AgentCopy $copy, array $lostFiles = []): void
    {
        $this->canCleanUp($actorId, $copy, $lostFiles)->assertFree();

        $this->launcher->stopAgentContainer($actorId);

        $copy->remove($lostFiles);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forceCleanUp(string $actorId, AgentCopy $copy): void
    {
        $this->launcher->stopAgentContainer($actorId);

        $copy->removeByForce();
    }
}
