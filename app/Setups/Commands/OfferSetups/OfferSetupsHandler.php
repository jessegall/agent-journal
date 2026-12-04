<?php

declare(strict_types=1);

namespace App\Setups\Commands\OfferSetups;

use App\Bus\Contracts\CommandHandler;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;

final readonly class OfferSetupsHandler implements CommandHandler
{
    public function __construct(private SetupCatalogue $setups) {}

    public function handle(OfferSetupsCommand $command): void
    {
        $offered = SetupRun::resolveSetupKeysOfOwner();

        foreach ($this->setups->all() as $setup) {
            if (! in_array($setup->key, $offered, true)) {
                SetupRun::create($command->dispatchedBy(), $setup->key, $setup->firstStep()->key);
            }
        }
    }
}
