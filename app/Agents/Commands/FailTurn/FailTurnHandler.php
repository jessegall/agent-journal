<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
final readonly class FailTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

    ) {}

    /**
     * Fails the turn and its deliveries while its reservation stands and its session is not departing.
     *
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    public function handle(FailTurnCommand $command): Generator
    {
        $session = $this->session->resolve();

        $reserved = $session->turnOf($command->turnId)->filter(static fn (SessionTurn $turn) => $turn->isReserved());

        if ($this->hasNoTurnToFail($reserved, $session)) {
            return;
        }

        $turn = $reserved->get();

        yield new FailDeliveriesCommand($session->agent_id, $turn->id);

        $turn->fail();
        $session->endTurn(false);
    }

    /** @param  \PhpOption\Option<*>  $reserved */
    private function hasNoTurnToFail(\PhpOption\Option $reserved, \App\Agents\Models\AgentSession $session): bool
    {
        return $reserved->isEmpty() || $session->isDeparting();
    }
}
