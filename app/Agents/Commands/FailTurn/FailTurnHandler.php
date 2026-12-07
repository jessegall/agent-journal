<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailTurn;

use App\Agents\Commands\EndAgentSessionTurn\EndAgentSessionTurnCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Messages\Commands\FailDeliveries\FailDeliveriesCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\Option;

#[Atomic]
#[RunContext(CommandEntry::DriverWorker, 'turn failure')]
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
     * @return Generator<int, FailDeliveriesCommand|EndAgentSessionTurnCommand, null, void>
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

        yield new EndAgentSessionTurnCommand($session->id, false);
    }

    /** @param  \PhpOption\Option<*>  $reserved */
    private function hasNoTurnToFail(Option $reserved, AgentSession $session): bool
    {
        return $reserved->isEmpty() || $session->isDeparting();
    }
}
