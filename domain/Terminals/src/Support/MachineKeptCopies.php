<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Projects\Contracts\KeptCopySource;
use Override;

/**
 * Gives the agents that are gone and whose copy a user's machine keeps.
 */
final readonly class MachineKeptCopies implements KeptCopySource
{
    public function __construct(private MachineCopyLog $log) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentsWithKeptCopies(string $userActorId): array
    {
        return array_values($this->log->keptOf($userActorId));
    }
}
