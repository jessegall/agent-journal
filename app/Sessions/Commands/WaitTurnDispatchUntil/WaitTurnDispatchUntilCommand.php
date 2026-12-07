<?php

declare(strict_types=1);

namespace App\Sessions\Commands\WaitTurnDispatchUntil;

use App\Sessions\SessionCommand;

/**
 * Lets go of one turn dispatch and makes it due at once. Only AdmitTurnDispatch, ReleaseTurnDispatchClaims, SettleTurnDispatch run it.
 *
 * @extends SessionCommand<null>
 */
final readonly class WaitTurnDispatchUntilCommand extends SessionCommand
{
    public function __construct(public string $turnDispatchId) {}
}
