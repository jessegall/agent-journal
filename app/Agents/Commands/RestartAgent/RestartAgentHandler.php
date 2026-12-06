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
use Generator;

#[AtomicChildren('A restart of an idle session is applied with it.')]
final readonly class RestartAgentHandler implements CommandHandler
{
    /**
     * @return Generator<int, ApplyAgentRestartCommand, mixed, string|null>
     */
    public function handle(RestartAgentCommand $command): Generator
    {
        $session = $this->lockedLiveSession($command->agentId);

        if ($session === null) {
            return null;
        }

        $open = AgentRestartResolver::openOfAgent($command->agentId)->locked()->optional()->resolve()->getOrElse(null);

        if ($open !== null) {
            $open->widen($command->projectChange, ...$command->settings);

            return $open->id;
        }

        $turn = SessionTurnResolver::liveOf($session->id)->optional()->resolve()->getOrElse(null);
        $restart = AgentRestart::create($session, $turn, $command->projectChange, ...$command->settings);

        if ($turn === null) {
            yield new ApplyAgentRestartCommand($restart->id);
        }

        return $restart->id;
    }

    private function lockedLiveSession(string $agentId): AgentSession|null
    {
        AgentResolver::forFolderChange($agentId)->locked()->one()->resolve();

        return AgentSessionResolver::liveOf($agentId)->optional()->resolve()->getOrElse(null);
    }
}
