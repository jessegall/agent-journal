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
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[AtomicChildren('A restart of an idle session is applied with it.')]
final readonly class RestartAgentHandler implements CommandHandler
{
    public function __construct(
        #[Locked]
        private AgentRestartResolver $agentRestartResolver,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Locked]
        private AgentResolver $agentResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * @return Generator<int, ApplyAgentRestartCommand, mixed, Option<string>>
     */
    public function handle(RestartAgentCommand $command): Generator
    {
        $live = $this->lockedLiveSession($command->agentId);

        if ($live->isEmpty()) {
            return None::create();
        }

        $open = $this->agentRestartResolver->openForAgent($command->agentId)->optional()->resolve();

        if ($open->isDefined()) {
            return Some::create($this->widened($open->get(), $command));
        }

        $restartId = yield from $this->restart($live->get(), $command);

        return Some::create($restartId);
    }

    private function widened(AgentRestart $open, RestartAgentCommand $command): string
    {
        $open->widen($command->projectChange, ...$command->settings);

        return $open->id;
    }

    /**
     * A new restart of the session, applied at once when no turn is live, else when the live turn ends.
     *
     * @return Generator<int, ApplyAgentRestartCommand, mixed, string>
     */
    private function restart(AgentSession $session, RestartAgentCommand $command): Generator
    {
        $turn = $this->sessionTurnResolver->liveFor($session->id)->optional()->resolve();
        $restart = AgentRestart::create($session, $turn, $command->projectChange, ...$command->settings);

        if ($turn->isEmpty()) {
            yield new ApplyAgentRestartCommand($restart->id);
        }

        return $restart->id;
    }

    /**
     * @return Option<AgentSession>
     */
    private function lockedLiveSession(string $agentId): Option
    {
        $this->agentResolver->oneById($agentId)->resolve();

        return $this->agentSessionResolver->liveFor($agentId)->optional()->resolve();
    }
}
