<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\TurnDispatch;

final readonly class ClaimTurnDispatchHandler implements CommandHandler
{
    public function handle(ClaimTurnDispatchCommand $command): TurnDispatchClaim|null
    {
        $dispatch = TurnDispatch::findNextDueLocked();

        if ($dispatch === null) {
            return null;
        }

        $dispatch->claim();

        return new TurnDispatchClaim($dispatch->id, (string) $dispatch->claim);
    }
}
