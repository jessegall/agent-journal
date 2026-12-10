<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetups;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Data\SetupEntryData;
use App\Setups\Dtos\Support\Setup;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;

/**
 * Offers the actor every setup it has no run of yet, then answers its open runs in setup order.
 *
 * @deprecated
 */
final readonly class EnterSetupsHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<Collection<int, SetupRun>>  $runs
     * @param  SetupRunResolver<Collection<int, SetupRun>>  $offered
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private SetupRunResolver $runs,

        #[Many]
        private SetupRunResolver $offered,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,

    ) {}

    public function handle(EnterSetupsCommand $command): SetupEntryData
    {
        $offered = $this->offered->ownedBy($command->actor())->resolve();

        foreach ($this->setups->all() as $setup) {
            if ($this->isOffered($setup, $offered)) {
                continue;
            }

            SetupRun::create($command->actor(), $setup->key, $setup->firstStep()->key);
        }

        $openRuns = $this->runs->openInSetupOrder()->resolve();

        $openRunIds = $openRuns->pluck('id')->all();

        return new SetupEntryData(array_values($openRunIds));
    }

    /**
     * Whether the actor has a run of the setup already.
     *
     * @param  Collection<int, SetupRun>  $offered
     */
    private function isOffered(Setup $setup, Collection $offered): bool
    {
        return $offered->contains('setup_key', $setup->key);
    }
}
