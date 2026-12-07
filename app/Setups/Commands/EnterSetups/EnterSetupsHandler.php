<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetups;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Data\SetupEntryData;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(SetupRun::class, new PredicateScope('openInSetupOrder'))]

/**
 * Offers the actor every setup it has no run of yet, then answers its open runs in setup order.
 */
final readonly class EnterSetupsHandler implements CommandHandler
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

    public function handle(EnterSetupsCommand $command): SetupEntryData
    {
        foreach ($this->setups->all() as $setup) {
            SetupRun::create($command->actor(), $setup->key, $setup->firstStep()->key);
        }

        $openRuns = $this->runs->resolve();

        $openRunIds = $openRuns->pluck('id')->all();

        return new SetupEntryData(array_values($openRunIds));
    }
}
