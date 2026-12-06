<?php

declare(strict_types=1);

namespace App\Sessions\Commands\EndAgentSession;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\ReleaseSessionProjects\ReleaseSessionProjectsCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Models\SessionSwitch;
use App\Sessions\Models\SessionTurn;
use App\Sessions\States\Support\SessionStateLifecycle;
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

/**
 * Ends a session whose driver has stopped: its live turn exits, its projects are released, its states close and its
 * token is revoked; the session a switch waited for then opens.
 */

#[AtomicChildren('Releasing the projects and opening the next session belong to the ending.')]
final readonly class EndAgentSessionHandler implements CommandHandler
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

        // ----------[ Dependencies ]----------

        private SessionStateLifecycle $states,

    ) {}

    /**
     * @return Generator<int, ReleaseSessionProjectsCommand|OpenSessionCommand, mixed, void>
     */
    public function handle(EndAgentSessionCommand $command): Generator
    {
        $session = $this->session->resolve();
        $agent = $session->agent()->firstOrFail();

        if (! $session->isDeparting()) {
            return;
        }

        $this->exitLiveTurn();

        yield new ReleaseSessionProjectsCommand($session->id);

        $this->end($session);

        foreach ($this->takenSwitchOf($agent) as $switch) {
            yield new OpenSessionCommand($agent->id, $switch->options());
        }
    }

    private function exitLiveTurn(): void
    {
        $turn = $this->turn->live()->resolve();
        $turn->forAll(static fn (SessionTurn $live) => $live->exit());
    }

    /**
     * Closes the session's states, marks it ended now and revokes its token.
     */
    private function end(AgentSession $session): void
    {
        $this->states->close($session->target);
        $session->endAt(CarbonImmutable::now());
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
