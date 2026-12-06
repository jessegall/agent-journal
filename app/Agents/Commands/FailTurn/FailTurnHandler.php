<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('A failed reservation and its waiting deliveries settle together.')]
final readonly class FailTurnHandler implements CommandHandler
{
    public function __construct(
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Locked]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    public function handle(FailTurnCommand $command): Generator
    {
        $found = $this->sessionTurnResolver->optionalById($command->turnId)->resolve();

        if ($found->isEmpty()) {
            return;
        }

        yield from $this->fail($found->get());
    }

    /**
     * Fails the turn and its deliveries while its reservation stands and its session is not departing.
     *
     * @return Generator<int, FailDeliveriesCommand, null, void>
     */
    private function fail(SessionTurn $turn): Generator
    {
        $session = $this->agentSessionResolver->oneById($turn->session_id)->resolve();
        $foundLocked = $this->sessionTurnResolver->reservedWithId($turn->id)->locked()->optional()->resolve();

        if ($foundLocked->isEmpty() || $session->isDeparting()) {
            return;
        }

        $locked = $foundLocked->get();

        yield new FailDeliveriesCommand($session->agent_id, $locked->id);
        $locked->fail();
        $this->agentSessionResolver->oneById($session->id)->resolve()->endTurn(false);
    }
}
