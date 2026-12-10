<?php

declare(strict_types=1);

namespace App\Agents\Commands\RetryProviderSession;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

/**
 * Resumes the same provider session of the agent's live session once more and offers its held work again.
 *
 * @deprecated
 */
#[Atomic]
final readonly class RetryProviderSessionHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Load('driver')]
        private AgentSessionResolver $session,

        private AgentResolver $agent,

    ) {}

    /**
     * @throws StartRefused
     */
    public function handle(RetryProviderSessionCommand $command): void
    {
        $session = $this->session->liveForAgent($command->agentId)->resolve();

        if ($session->isEmpty()) {
            throw StartRefused::notRunning($this->agent->byId($command->agentId)->resolve()->name);
        }

        $session->get()->driver?->retryProviderSession();
    }
}
