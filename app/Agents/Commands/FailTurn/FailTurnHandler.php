<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;
use Generator;
use PhpOption\Option;

#[AtomicChildren('A failed reservation and its waiting deliveries settle together.')]
final readonly class FailTurnHandler implements CommandHandler
{
    /**
     * @param  SessionTurnResolver<Option<SessionTurn>>  $found
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     * @param  AgentSessionResolver<AgentSession>  $latestSession
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Bind('turnId')]
        private SessionTurnResolver $found,

        #[ResolvesAs(ModelResolver::ONE), Bind('found.session_id'), Locked]
        private AgentSessionResolver $session,

        #[ResolvesAs(ModelResolver::OPTION), Bind('turnId'), Locked]
        private SessionTurnResolver $turn,

        #[ResolvesAs(ModelResolver::ONE), Bind('found.session_id'), Locked]
        private AgentSessionResolver $latestSession,

    ) {}

    /**
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    public function handle(FailTurnCommand $command): Generator
    {
        if ($this->found->exists()) {
            yield from $this->fail();
        }
    }

    /**
     * Fails the turn and its deliveries while its reservation stands and its session is not departing.
     *
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    private function fail(): Generator
    {
        $session = $this->session->resolve();
        $foundLocked = $this->turn->reserved()->resolve();

        if ($foundLocked->isEmpty() || $session->isDeparting()) {
            return;
        }

        $locked = $foundLocked->get();

        yield new FailDeliveriesCommand($session->agent_id, $locked->id);
        $locked->fail();
        $this->latestSession->resolve()->endTurn(false);
    }
}
