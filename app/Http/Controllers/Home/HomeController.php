<?php

declare(strict_types=1);

namespace App\Http\Controllers\Home;

use App\Bus\Attributes\DispatchesCommand;
use App\Http\Controllers\JournalController;
use App\Http\Pages\Home\HomePage;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;
use Inertia\Response;

/**
 * Home: the overview of what needs the owner and how the week went, rendered from its page object.
 *
 * @deprecated
 */
final readonly class HomeController extends JournalController
{
    /**
     * Its route's OpenSetupOnEntry runs the entry first, so an owner with a setup still open never reaches Home.
     */
    #[DispatchesCommand(EnterSetupsCommand::class)]
    public function __invoke(): Response
    {
        return $this->renderPage(HomePage::class);
    }
}
