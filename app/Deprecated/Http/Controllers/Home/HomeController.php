<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Home;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Controllers\JournalController;
use App\Deprecated\Http\Pages\Home\HomePage;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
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
