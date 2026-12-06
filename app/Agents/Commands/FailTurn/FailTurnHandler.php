<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use Generator;

#[AtomicChildren('A failed reservation and its waiting deliveries settle together.')]
final readonly class FailTurnHandler implements CommandHandler
{
    /**
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    public function handle(FailTurnCommand $command): Generator
    {
        $turn = SessionTurn::findOfRequest($command->turnId);

        if ($turn === null) {
            return;
        }

        $session = AgentSessionResolver::forUpdate($turn->session_id)->locked()->one()->resolve();
        $locked = SessionTurn::findLockedReservation($turn->id);

        if ($locked === null || $session->isDeparting()) {
            return;
        }

        yield new FailDeliveriesCommand($session->agent_id, $locked->id);
        $locked->fail();
        AgentSession::endTurnOf($session->id, false);
    }
}
