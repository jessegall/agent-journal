<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

/**
 * Says which model is an agent's own, by what it was set up as, so no task it gets on that model is asked about.
 */
interface OwnModelSource
{
    /**
     * Whether the agent's setup names the provider's model as its own.
     */
    public function isOwnModel(string $actorId, string $provider, string $model): bool;
}
