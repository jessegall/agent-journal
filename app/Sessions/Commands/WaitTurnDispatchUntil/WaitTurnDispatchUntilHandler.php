<?php

declare(strict_types=1);

namespace App\Sessions\Commands\WaitTurnDispatchUntil;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

/**
 * Makes the one change of the turn dispatch its command names.
 */
final readonly class WaitTurnDispatchUntilHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('turnDispatchId'), Lock]
        private TurnDispatchResolver $dispatch,

    ) {}

    public function handle(WaitTurnDispatchUntilCommand $command): void
    {
        $turnDispatch = $this->dispatch->resolve();

        $until = CarbonImmutable::now()->addSeconds($command->delaySeconds);

        $turnDispatch->waitUntil($until);
    }
}
