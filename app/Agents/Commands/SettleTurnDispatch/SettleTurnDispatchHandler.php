<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Enums\SessionTurnStatus;
use Carbon\CarbonImmutable;

final readonly class SettleTurnDispatchHandler implements CommandHandler
{
    /**
     * How long a turn still reserved after its start waits before the dispatcher tries it again.
     */
    private const int SECONDS_BEFORE_RETRY = 10;

    public function handle(SettleTurnDispatchCommand $command): void
    {
        $dispatch = TurnDispatchResolver::heldLocked($command->id, $command->claim)->locked()->optional()->resolve()->getOrElse(null);

        if ($dispatch === null) {
            return;
        }

        $turn = SessionTurnResolver::ofRequest($dispatch->id)->optional()->resolve()->getOrElse(null);

        if ($turn?->status === SessionTurnStatus::Reserved) {
            $dispatch->waitUntil(CarbonImmutable::now()->addSeconds(self::SECONDS_BEFORE_RETRY));

            return;
        }

        $dispatch->finish();
    }
}
