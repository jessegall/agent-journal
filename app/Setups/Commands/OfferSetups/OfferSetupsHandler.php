<?php

declare(strict_types=1);

namespace App\Setups\Commands\OfferSetups;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(SetupRun::class, new PredicateScope('withinSetupLimit'))]

/**
 * Starts a run of each setup the actor has no run of yet.
 */
final readonly class OfferSetupsHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<Collection<int, SetupRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private SetupRunResolver $runs,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,

    ) {}

    public function handle(OfferSetupsCommand $command): void
    {
        $runs = $this->runs->resolve();

        $offered = $runs->pluck('setup_key')->all();

        foreach ($this->setups->all() as $setup) {
            if (! in_array($setup->key, $offered, true)) {
                SetupRun::create($command->actor(), $setup->key, $setup->firstStep()->key);
            }
        }
    }
}
