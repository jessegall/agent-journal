<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReleaseStopHold;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Events\StopHoldReleased;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, new PredicateScope('liveForAgent', new Bind('agentId')))]

final readonly class ReleaseStopHoldHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AgentResolver $agent,

        #[Optional]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, AfterCommit, null, void>
     *
     * @throws StartRefused when the agent runs no session
     */
    public function handle(ReleaseStopHoldCommand $command): Generator
    {
        $session = $this->session->resolve()->getOrCall($this->refuseNotRunning(...));

        yield new StopHoldReleased($command->agentId, $session->id, $command->holdId)->afterCommit();
    }

    private function refuseNotRunning(): never
    {
        throw StartRefused::notRunning($this->agent->resolve()->nameWithId());
    }
}
