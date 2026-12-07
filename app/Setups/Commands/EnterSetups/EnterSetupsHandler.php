<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetups;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Data\SetupEntryData;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(SetupRun::class, new PredicateScope('openInSetupOrder'))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Offers the actor any setup it has no run of yet, then answers its open runs in setup order.
 */
final readonly class EnterSetupsHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<Collection<int, SetupRun>>  $openRuns
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private SetupRunResolver $openRuns,

    ) {}

    /**
     * @return Generator<int, OfferSetupsCommand, null, SetupEntryData>
     */
    public function handle(EnterSetupsCommand $command): Generator
    {
        yield new OfferSetupsCommand();

        $openRuns = $this->openRuns->resolve();
        $openRunIds = $openRuns->pluck('id')->all();

        return new SetupEntryData(array_values($openRunIds));
    }
}
