<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReleaseStopHold;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Events\StopHoldReleased;
use App\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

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
