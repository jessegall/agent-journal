<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class SettleTurnDispatchHandler implements CommandHandler
{
    /**
     * How long a turn still reserved after its start waits before the dispatcher tries it again.
     */
    private const int SECONDS_BEFORE_RETRY = 10;

    public function __construct(
        #[Locked]
        private TurnDispatchResolver $turnDispatchResolver,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
    ) {}

    public function handle(SettleTurnDispatchCommand $command): void
    {
        $found = $this->turnDispatchResolver->withIdHeldBy($command->id, $command->claim)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $dispatch = $found->get();

        $turn = $this->sessionTurnResolver->optionalById($dispatch->id)->resolve();
        $reserved = $turn->filter(static fn (SessionTurn $started) => $started->status === SessionTurnStatus::Reserved);

        if ($reserved->isDefined()) {
            $dispatch->waitUntil(CarbonImmutable::now()->addSeconds(self::SECONDS_BEFORE_RETRY));

            return;
        }

        $dispatch->finish();
    }
}
