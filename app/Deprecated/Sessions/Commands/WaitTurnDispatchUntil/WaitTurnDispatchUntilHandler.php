<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\WaitTurnDispatchUntil;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Sessions\TurnDispatchResolver;
use App\Deprecated\Sessions\Models\TurnDispatch;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use App\Deprecated\Sessions\Commands\WaitTurnDispatchUntil\WaitTurnDispatchUntilCommand;

/**
 * Makes the one change of the turn dispatch its command names.
 *
 * @deprecated
 */
final readonly class WaitTurnDispatchUntilHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TurnDispatchResolver $dispatch,

    ) {}

    public function handle(WaitTurnDispatchUntilCommand $command): void
    {
        $turnDispatch = $this->dispatch->byId($command->turnDispatchId)->resolve();

        $until = CarbonImmutable::now()->addSeconds($command->delaySeconds);

        $turnDispatch->waitUntil($until);
    }
}
