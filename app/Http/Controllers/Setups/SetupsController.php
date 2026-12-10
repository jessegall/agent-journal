<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setups;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Controllers\JournalController;
use App\Http\Pages\Setups\SetupsPage;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use Inertia\Response;

/**
 * Settings › Setups: every setup the journal offers the owner is offered first, so the list holds them all.
 *
 * @deprecated
 */
final readonly class SetupsController extends JournalController
{
    #[DispatchesCommand(EnterSetupsCommand::class)]
    public function __invoke(CommandBus $commands): Response
    {
        $commands->run(new EnterSetupsCommand());

        return $this->renderPage(SetupsPage::class);
    }
}
