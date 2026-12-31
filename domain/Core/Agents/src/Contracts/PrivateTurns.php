<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Judges whether the words of a turn stayed with one user and their agents.
 */
#[Scoped]
#[Bind(Support\PrivateTurns::class)]
interface PrivateTurns
{
    /**
     * Whether every chat the turn counts for, each chat those were made in and each chat the agent's line of agents
     * began in never held anybody but the user and their agents. A chat that cannot be read counts as shared.
     *
     * @param  string  $ownerId
     * @param  string  $actorId  the agent whose turn it is
     * @param  string  $runId
     * @return bool
     */
    public function isPrivateTo(string $ownerId, string $actorId, string $runId): bool;
}
