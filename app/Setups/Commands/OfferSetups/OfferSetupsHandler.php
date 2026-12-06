<?php

declare(strict_types=1);

namespace App\Setups\Commands\OfferSetups;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Resolver;

final readonly class OfferSetupsHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SetupRunResolver $run,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,

    ) {}

    public function handle(OfferSetupsCommand $command): void
    {
        $offered = $this->run->setupKeysForOwner()->resolve();

        foreach ($this->setups->all() as $setup) {
            if (! in_array($setup->key, $offered, true)) {
                SetupRun::create($command->dispatchedBy(), $setup->key, $setup->firstStep()->key);
            }
        }
    }
}
