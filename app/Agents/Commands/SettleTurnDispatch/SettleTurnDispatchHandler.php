<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use App\Bus\Contracts\CommandHandler;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use Carbon\CarbonImmutable;

final readonly class SettleTurnDispatchHandler implements CommandHandler
{
    /**
     * How long a turn still reserved after its start waits before the dispatcher tries it again.
     */
    private const int SECONDS_BEFORE_RETRY = 10;

    public function handle(SettleTurnDispatchCommand $command): void
    {
        $dispatch = TurnDispatch::findHeldLocked($command->id, $command->claim);

        if ($dispatch === null) {
            return;
        }

        $turn = SessionTurn::findOfRequest($dispatch->id);

        if ($turn?->status === SessionTurnStatus::Reserved) {
            $dispatch->waitUntil(CarbonImmutable::now()->addSeconds(self::SECONDS_BEFORE_RETRY));

            return;
        }

        $dispatch->finish();
    }
}
