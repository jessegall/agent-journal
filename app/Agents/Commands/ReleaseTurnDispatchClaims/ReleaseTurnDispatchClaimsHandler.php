<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(TurnDispatch::class, new PredicateScope('claimedBatch', new Bind('limit')))]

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

    public function handle(ReleaseTurnDispatchClaimsCommand $command): void
    {
        foreach ($this->dispatches->resolve() as $dispatch) {
            $dispatch->waitUntil(CarbonImmutable::now());
        }
    }
}
