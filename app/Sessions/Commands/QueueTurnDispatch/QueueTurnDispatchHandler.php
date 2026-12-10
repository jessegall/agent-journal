<?php

declare(strict_types=1);

namespace App\Sessions\Commands\QueueTurnDispatch;

use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\TurnDispatch;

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
