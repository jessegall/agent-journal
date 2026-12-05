<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetups;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use App\Setups\Data\SetupEntryData;
use App\Setups\Models\SetupRun;
use Generator;

#[AtomicChildren('The setups are offered in the transaction that reads which of them are open.')]
final readonly class EnterSetupsHandler implements CommandHandler
{
    /**
     * @return Generator<int, OfferSetupsCommand, null, SetupEntryData>
     */
    public function handle(EnterSetupsCommand $command): Generator
    {
        yield new OfferSetupsCommand();
        $openRunIds = SetupRun::resolveOpenRunIdsOfOwner();

        return new SetupEntryData($openRunIds);
    }
}
