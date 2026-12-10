<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Setups;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Setups\SetupsPage;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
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
