<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReleaseStopHold;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Events\StopHoldReleased;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

final readonly class ReleaseStopHoldHandler implements CommandHandler
{
    public function __construct(
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private AgentResolver $agentResolver,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, void>
     *
     * @throws StartRefused when the agent runs no session
     */
    public function handle(ReleaseStopHoldCommand $command): Generator
    {
        $live = $this->agentSessionResolver->liveFor($command->agentId)->optional()->resolve();
        $session = $live->getOrCall(fn () => $this->refuseNotRunning($command->agentId));

        yield new StopHoldReleased($command->agentId, $session->id, $command->holdId)->afterCommit();
    }

    private function refuseNotRunning(string $agentId): never
    {
        $name = $this->agentResolver->namesFor([$agentId])->resolve()[0];

        throw StartRefused::notRunning($name);
    }
}
