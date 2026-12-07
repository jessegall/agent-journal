<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Commands\WaitTurnDispatchUntil\WaitTurnDispatchUntilCommand;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(TurnDispatch::class, new PredicateScope('claimedBatch', new Bind('limit')))]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::DriverWorker, 'turn dispatch claims release')]

final readonly class ReleaseTurnDispatchClaimsHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<Collection<int, TurnDispatch>>  $dispatches
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private TurnDispatchResolver $dispatches,

    ) {}

    /**
     * @return Generator<int, WaitTurnDispatchUntilCommand, mixed, void>
     */
    public function handle(ReleaseTurnDispatchClaimsCommand $command): Generator
    {
        foreach ($this->dispatches->resolve() as $dispatch) {
            yield new WaitTurnDispatchUntilCommand($dispatch->id);
        }
    }
}
