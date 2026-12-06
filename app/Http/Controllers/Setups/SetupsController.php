<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Controllers\JournalController;
use App\Http\Pages\Setups\SetupsPage;
use App\Setups\Commands\OfferSetups\OfferSetupsCommand;
use Inertia\Response;

/**
 * Settings › Setups: every setup the journal offers the owner is offered first, so the list holds them all.
 */
final readonly class SetupsController extends JournalController
{
    #[DispatchesCommand(OfferSetupsCommand::class)]
    public function __invoke(CommandBus $commands): Response
    {
        $commands->run(new OfferSetupsCommand());

        return $this->renderPage(SetupsPage::class);
    }
}
