<?php

declare(strict_types=1);

namespace App\Agents\Commands\RestartAgent;

use App\Agents\Commands\ApplyAgentRestart\ApplyAgentRestartCommand;
use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use PhpOption\Option;

#[AtomicChildren('A restart of an idle session is applied with it.')]
final readonly class RestartAgentHandler implements CommandHandler
{
    public function __construct(
        #[Resolver(lock: true)]
        private AgentRestartResolver $agentRestartResolver,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver(lock: true)]
        private AgentResolver $agentResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * @return Generator<int, ApplyAgentRestartCommand, mixed, string|null>
     */
    public function handle(RestartAgentCommand $command): Generator
    {
        $live = $this->lockedLiveSession($command->agentId);

        if ($live->isEmpty()) {
            return null;
        }

        $session = $live->get();

        $found = $this->agentRestartResolver->openOfAgent($command->agentId)->optional()->resolve();

        if ($found->isDefined()) {
            $open = $found->get();
            $open->widen($command->projectChange, ...$command->settings);

            return $open->id;
        }

        $turn = $this->sessionTurnResolver->liveOf($session->id)->optional()->resolve()->getOrElse(null);
        $restart = AgentRestart::create($session, $turn, $command->projectChange, ...$command->settings);

        if ($turn === null) {
            yield new ApplyAgentRestartCommand($restart->id);
        }

        return $restart->id;
    }

    /**
     * @return Option<AgentSession>
     */
    private function lockedLiveSession(string $agentId): Option
    {
        $this->agentResolver->forFolderChange($agentId)->one()->resolve();

        return $this->agentSessionResolver->liveOf($agentId)->optional()->resolve();
    }
}
