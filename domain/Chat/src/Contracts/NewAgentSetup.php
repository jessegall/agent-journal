<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * What a domain that starts a chat does with its new agent before the agent first starts.
 */
interface NewAgentSetup
{
    /**
     * Sets up the agent, which runs on the driver, model and effort.
     */
    public function setUp(string $agentActorId, AccountProvider $driver, string $model, string $effort): void;
}
