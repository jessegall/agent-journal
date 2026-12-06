<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Agents\AgentContainerHandoff;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Routines\RoutineCommandScope;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;
use Generator;

/**
 * Reserves the turn's container start once and makes the turn's token the session's credential before Docker starts it.
 */
#[AtomicChildren('The turn\'s token is admitted with the reservation of its start.')]
final readonly class ReserveContainerStartHandler implements CommandHandler
{
    public function __construct(
        private AgentContainerHandoff $handoff,
        private TurnTokenFactory $tokens,
        private RoutineCommandScope $routine,
    ) {}

    /**
     * @return Generator<int, ReplaceSessionTokenCommand, mixed, bool>
     */
    public function handle(ReserveContainerStartCommand $command): Generator
    {
        $isReserved = $this->handoff->run($command->turnId, fn (SessionTurn $turn) => $this->reserve($turn, $command->digest));

        if (! $isReserved) {
            $this->routine->recordDecision($command, false);

            return false;
        }

        $turn = SessionTurnResolver::one($command->turnId)->resolve();
        $digest = SessionToken::digestOf($this->tokens->make($turn));

        yield new ReplaceSessionTokenCommand($turn->session_id, $digest);

        $this->routine->recordDecision($command, true);

        return true;
    }

    private function reserve(SessionTurn $turn, string $digest): bool
    {
        if ($turn->status !== SessionTurnStatus::Reserved || $turn->container_start_digest !== null) {
            return false;
        }

        $turn->reserveContainerStart($digest);

        return true;
    }
}
