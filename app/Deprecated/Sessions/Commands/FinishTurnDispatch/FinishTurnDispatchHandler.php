<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\FinishTurnDispatch;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Sessions\TurnDispatchResolver;
use App\Deprecated\Sessions\Models\TurnDispatch;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Sessions\Commands\FinishTurnDispatch\FinishTurnDispatchCommand;

/**
 * Finishes the dispatch.
 *
 * @deprecated
 */
final readonly class FinishTurnDispatchHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TurnDispatchResolver $dispatch,

    ) {}

    public function handle(FinishTurnDispatchCommand $command): void
    {
        $dispatch = $this->dispatch->byId($command->turnDispatchId)->resolve();

        $dispatch->finish();
    }
}
