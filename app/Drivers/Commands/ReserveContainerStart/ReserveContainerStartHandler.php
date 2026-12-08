<?php

declare(strict_types=1);

namespace App\Drivers\Commands\ReserveContainerStart;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionToken;
use App\Sessions\Models\SessionTurn;
use App\Sessions\TurnTokenFactory;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Reserves the turn's container start once and makes the turn's token the session's credential before Docker starts it.
 */
#[Atomic]
final readonly class ReserveContainerStartHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private AgentContainerService $containers,
        private TurnTokenFactory $tokens,

    ) {}

    /**
     * @return Generator<int, ReplaceSessionTokenCommand, mixed, void>
     */
    public function handle(ReserveContainerStartCommand $command): Generator
    {
        $session = $this->session->resolve();

        $reservable = $session->turnOf($command->turnId)->filter(self::canReserve(...));
        $driver = $this->drivers->get($session->driver_key);

        if ($reservable->isEmpty() || ! $this->takesContainerStarts($session, $driver)) {
            return;
        }

        $turn = $reservable->get();

        $this->reserve($driver, $session, $turn);

        $digest = $this->tokenDigestOf($turn);

        yield new ReplaceSessionTokenCommand($session->id, $digest);
    }

    private function reserve(ContainerDriver $driver, AgentSession $session, SessionTurn $turn): void
    {
        $digest = $this->containers->startDigest($driver, $session, $turn);
        $turn->reserveContainerStart($digest);
    }

    /**
     * The digest of the token the turn's container is given.
     */
    private function tokenDigestOf(SessionTurn $turn): string
    {
        $token = $this->tokens->make($turn);

        return SessionToken::digestOf($token);
    }

    /** @phpstan-assert-if-true ContainerDriver $driver */
    private function takesContainerStarts(AgentSession $session, AgentDriver $driver): bool
    {
        return $driver instanceof ContainerDriver && $session->isActive() && $session->departure_requested_at === null;
    }

    private static function canReserve(SessionTurn $turn): bool
    {
        return $turn->status === SessionTurnStatus::Reserved && $turn->container_start_digest === null;
    }
}
