<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetups;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Data\SetupEntryData;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[Atomic]
final readonly class EnterSetupsHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SetupRunResolver $run,

    ) {}

    /**
     * @return Generator<int, OfferSetupsCommand, null, SetupEntryData>
     */
    public function handle(EnterSetupsCommand $command): Generator
    {
        yield new OfferSetupsCommand();

        $openRunIds = $this->run->openRunIdsForOwner()->resolve();

        return new SetupEntryData($openRunIds);
    }
}
