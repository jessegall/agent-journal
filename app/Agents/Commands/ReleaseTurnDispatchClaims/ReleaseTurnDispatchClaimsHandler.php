<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Commands\WaitTurnDispatchUntil\WaitTurnDispatchUntilCommand;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
#[Atomic]

final readonly class ReleaseTurnDispatchClaimsHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<Collection<int, TurnDispatch>>  $dispatches
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private TurnDispatchResolver $dispatches,

    ) {}

    /**
     * @return Generator<int, WaitTurnDispatchUntilCommand, mixed, void>
     */
    public function handle(ReleaseTurnDispatchClaimsCommand $command): Generator
    {
        foreach ($this->dispatches->claimedBatch($command->limit)->resolve() as $dispatch) {
            yield new WaitTurnDispatchUntilCommand($dispatch->id);
        }
    }
}
