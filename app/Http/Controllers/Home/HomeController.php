<?php

declare(strict_types=1);

namespace App\Http\Controllers\Home;

use App\Bus\Attributes\Dispatches;
use App\Http\Pages\Home\HomePage;
use App\Setups\Commands\EnterSetups\EnterSetupsCommand;

/**
 * Home: the overview of what needs the owner and how the week went, rendered from its page object.
 */
final readonly class HomeController
{
    public const string PAGE = HomePage::COMPONENT;

    /**
     * Its route's OpenSetupOnEntry runs the entry first, so an owner with a setup still open never reaches Home.
     */
    #[Dispatches(EnterSetupsCommand::class)]
    public function __invoke(): HomePage
    {
        return HomePage::from();
    }
}
