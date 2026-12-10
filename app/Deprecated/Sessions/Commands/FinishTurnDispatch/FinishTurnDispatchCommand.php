<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\FinishTurnDispatch;

use App\Deprecated\Sessions\SessionCommand;

/**
 * Finishes a turn dispatch: it has nothing more to start. Only admitting and settling a turn dispatch run it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class FinishTurnDispatchCommand extends SessionCommand
{
    public function __construct(public string $turnDispatchId) {}
}
