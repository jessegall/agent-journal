<?php

declare(strict_types=1);

namespace App\Agents\Commands\RestartAgent;

use App\Agents\Commands\ApplyAgentRestart\ApplyAgentRestartCommand;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, [
    new PredicateScope('runningFor', new Bind('agentId')),
    new PredicateScope('newestFirst'),
])]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Restarts the agent's live session with new settings: an open restart is widened, else a new one is applied at once
 * when no turn is live, or when the live turn ends. An agent with no live session is not restarted.
 */
final readonly class RestartAgentHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     * @param  AgentSessionResolver<Option<AgentSession>>  $liveSession
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('openRestart')]
        private AgentResolver $agent,

        #[Optional]
        private AgentSessionResolver $liveSession,

    ) {}

    /**
     * @return Generator<int, ApplyAgentRestartCommand, mixed, Option<string>>
     */
    public function handle(RestartAgentCommand $command): Generator
    {
        $agent = $this->agent->resolve();
        $live = $this->liveSession->resolve();

        if ($live->isEmpty()) {
            return None::create();
        }

        $session = $live->get();
        $restart = self::restartOf($agent, $session, $command);

        if (self::isAppliedAtOnce($agent, $session)) {
            yield new ApplyAgentRestartCommand($session->agent_id, $restart->id);
        }

        return Some::create($restart->id);
    }

    /**
     * The agent's open restart widened with the command's settings, or else a new restart of the session, waiting on
     * its live turn when one runs.
     */
    private static function restartOf(Agent $agent, AgentSession $session, RestartAgentCommand $command): AgentRestart
    {
        $open = $agent->openRestart;
        $projectChange = $command->projectChange;
        $settings = $command->settings;

        if ($open !== null) {
            $open->widen($projectChange, ...$settings);

            return $open;
        }

        $turn = Option::fromValue($session->liveTurn);

        return $session->createAgentRestart($turn, $projectChange, ...$settings);
    }

    /**
     * Whether the restart applies now: it is a new one and no turn of the session is live.
     */
    private static function isAppliedAtOnce(Agent $agent, AgentSession $session): bool
    {
        return $agent->openRestart === null && $session->liveTurn === null;
    }
}
