<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use Domain\Profiles\Dto\AgentAccess;
use Domain\Profiles\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what an agent may do by the profiles that hold it.
 */
#[Scoped]
#[Bind(Support\AgentAccessReader::class)]
interface AgentAccessReader
{
    /**
     * What the profiles that hold the agent allow it: its own, and those of the agents above it in the same driver.
     */
    public function accessOf(string $actorId): AgentAccess;

    /**
     * What the profile of the agent and those of all agents above it allow together.
     */
    public function lineAccessOf(string $actorId): AgentAccess;
}
