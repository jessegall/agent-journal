<?php

declare(strict_types=1);

namespace App\Agents\Commands\KillAgentRun;

use App\Agents\Models\AgentRestart;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentRestartResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use PhpOption\Option;

#[Scoped(AgentRestart::class, [new IdScope(new EntryValue('command.restartId'))])]
final readonly class KillAgentRunHandler implements CommandHandler
{
    /**
     * @param  AgentRestartResolver<AgentRestart>  $agentRestart
     */
    public function __construct(
        private DriverService $drivers,
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private AgentRestartResolver $agentRestart,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * Ends the run of the restart's turn through its session's driver; a restart no longer open, or a turn that ended
     * meanwhile, is left as it is.
     */
    public function handle(KillAgentRunCommand $command): void
    {
        $restart = $this->agentRestart->resolve();
        $live = $this->liveTurnOf($restart);

        if (! $restart->stage->isOpen() || $live->isEmpty()) {
            return;
        }

        $turn = $live->get();

        $session = $this->agentSessionResolver->one($restart->session_id)->resolve();
        $this->drivers->get($session->driver_key)->endRun($turn);
        $restart->markKillRequested();
    }

    /**
     * The turn the restart waits on, while it is still live.
     *
     * @return Option<SessionTurn>
     */
    private function liveTurnOf(AgentRestart $restart): Option
    {
        $found = $this->sessionTurnResolver->option((string) $restart->turn_id)->resolve();

        return $found->filter(static fn (SessionTurn $turn) => $turn->status->isLive());
    }
}
