<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Pages\Setups\SetupsPage;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;

/**
 * Settings › Setups: every setup the journal offers the owner is offered first, so the list holds them all.
 */
final readonly class SetupsController
{
    public const string PAGE = SetupsPage::COMPONENT;

    #[Dispatches(OfferSetupsCommand::class)]
    public function __invoke(CommandBus $commands): SetupsPage
    {
        $commands->run(new OfferSetupsCommand());

        return SetupsPage::from();
    }
}
