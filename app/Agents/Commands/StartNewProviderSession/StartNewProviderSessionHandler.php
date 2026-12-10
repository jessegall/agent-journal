<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartNewProviderSession;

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
 * Starts a new provider session for the agent's live session and offers its held work again.
 *
 * @deprecated
 */
#[Atomic]
final readonly class StartNewProviderSessionHandler implements CommandHandler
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
    public function handle(StartNewProviderSessionCommand $command): void
    {
        $session = $this->session->liveForAgent($command->agentId)->resolve();

        if ($session->isEmpty()) {
            throw StartRefused::notRunning($this->agent->byId($command->agentId)->resolve()->name);
        }

        $session->get()->driver?->startNewProviderSession();
    }
}
