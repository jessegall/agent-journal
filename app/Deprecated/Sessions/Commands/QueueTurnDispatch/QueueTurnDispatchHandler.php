<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\QueueTurnDispatch;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Sessions\Models\TurnDispatch;
use App\Deprecated\Sessions\Commands\QueueTurnDispatch\QueueTurnDispatchCommand;

/**
 * Makes the dispatch of the turn.
 *
 * @deprecated
 */
final readonly class QueueTurnDispatchHandler implements CommandHandler
{
    public function handle(QueueTurnDispatchCommand $command): void
    {
        TurnDispatch::create($command->request);
    }
}
