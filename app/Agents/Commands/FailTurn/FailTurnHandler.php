<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('A failed reservation and its waiting deliveries settle together.')]
final readonly class FailTurnHandler implements CommandHandler
{
    public function __construct(
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver(lock: true)]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    public function handle(FailTurnCommand $command): Generator
    {
        $found = $this->sessionTurnResolver->ofRequest($command->turnId)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $turn = $found->get();

        $session = $this->agentSessionResolver->forUpdate($turn->session_id)->one()->resolve();
        $foundLocked = $this->sessionTurnResolver->reservation($turn->id)->locked()->optional()->resolve();

        if ($foundLocked->isEmpty()) {
            return;
        }

        $locked = $foundLocked->get();

        if ($session->isDeparting()) {
            return;
        }

        yield new FailDeliveriesCommand($session->agent_id, $locked->id);
        $locked->fail();
        $this->agentSessionResolver->oneById($session->id)->resolve()->endTurn(false);
    }
}
