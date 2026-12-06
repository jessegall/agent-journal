<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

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
     * @param  SessionTurnResolver<Option<SessionTurn>>  $turn
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Bind('turnId')]
        private SessionTurnResolver $found,

        #[ResolvesAs(ModelResolver::OPTION), Bind('turnId'), Locked]
        private SessionTurnResolver $turn,

    ) {}

    /**
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    public function handle(FailTurnCommand $command): Generator
    {
        $found = $this->found->resolve();

        if ($found->isDefined()) {
            yield from $this->fail($found->get());
        }
    }

    /**
     * Fails the turn and its deliveries while its reservation stands and its session is not departing.
     *
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    private function fail(SessionTurn $turn): Generator
    {
        $session = AgentSessionResolver::locking()->one($turn->session_id)->resolve();
        $foundLocked = $this->turn->reserved()->resolve();

        if ($foundLocked->isEmpty() || $session->isDeparting()) {
            return;
        }

        $locked = $foundLocked->get();

        yield new FailDeliveriesCommand($session->agent_id, $locked->id);
        $locked->fail();
        AgentSessionResolver::locking()->one($turn->session_id)->resolve()->endTurn(false);
    }
}
