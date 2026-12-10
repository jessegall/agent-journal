<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishTurnDispatch;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Finishes the dispatch.
 */
final readonly class FinishTurnDispatchHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('turnDispatchId'), Lock]
        private TurnDispatchResolver $dispatch,

    ) {}

    public function handle(FinishTurnDispatchCommand $command): void
    {
        $dispatch = $this->dispatch->resolve();

        $dispatch->finish();
    }
}
