<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\ReleaseStopHold;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Events\StopHoldReleased;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;
use App\Deprecated\Sessions\Commands\ReleaseStopHold\ReleaseStopHoldCommand;

/**
 * @deprecated
 */
final readonly class ReleaseStopHoldHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentResolver<Agent>  $agent
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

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
        $session = $this->session->liveForAgent($command->agentId)->resolve()->getOrCall(fn () => $this->refuseNotRunning($command));
        $released = new StopHoldReleased($command->agentId, $session->id, $command->holdId);

        yield $this->afterCommit($released);
    }

    private function refuseNotRunning(ReleaseStopHoldCommand $command): never
    {
        throw StartRefused::notRunning($this->agent->byId($command->agentId)->resolve()->name_with_id);
    }
}
