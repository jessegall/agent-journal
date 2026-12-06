<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishSessionStop;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Models\SessionSwitch;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SessionScope;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(SessionRecord::class, new SessionScope())]

// ----------[ Class ]----------

#[AtomicChildren('Opening and ending the session belong to this action.')]
final readonly class FinishSessionStopHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  SessionSwitchResolver<Option<SessionSwitch>>  $switch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

        #[Resolve(Resolve::OPTIONAL)]
        private SessionTurnResolver $turn,

        #[Resolve(Resolve::OPTIONAL)]
        private SessionSwitchResolver $switch,

    ) {}

    /**
     * @return Generator<int, ReleaseSessionProjectsCommand|EndAgentSessionCommand|OpenSessionCommand, mixed, void>
     */
    public function handle(FinishSessionStopCommand $command): Generator
    {
        $session = $this->session->resolve();
        $agent = $session->agent()->firstOrFail();

        if (! $session->isDeparting()) {
            return;
        }

        $this->exitLiveTurn();

        yield new ReleaseSessionProjectsCommand($session->id);

        yield new EndAgentSessionCommand($session->id);

        $this->revokeToken($session);

        foreach ($this->takenSwitchOf($agent) as $switch) {
            yield new OpenSessionCommand($agent->id, $switch->options());
        }
    }

    private function exitLiveTurn(): void
    {
        $turn = $this->turn->live()->resolve();
        $turn->forAll(static fn (SessionTurn $live) => $live->exit());
    }

    private function revokeToken(AgentSession $session): void
    {
        $credential = $session->sessionToken;

        if ($credential !== null) {
            $credential->revokeAt(CarbonImmutable::now());
        }
    }

    /**
     * The switch that waited on the session, taken away; none when none waited or the agent is retired.
     *
     * @return Option<SessionSwitch>
     */
    private function takenSwitchOf(Agent $agent): Option
    {
        $found = $this->switch->resolve();
        $found->forAll(static fn (SessionSwitch $switch) => $switch->delete());

        return $found->filterNot($agent->isRetired(...));
    }
}
