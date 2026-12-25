<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StopDashboardButton;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\ProjectPlugin;

#[Handles(StopDashboardButtonCommand::class)]
final readonly class StopDashboardButtonHandler extends CommandHandler
{
    /**
     * Puts the button back in rest. Its container ends by itself within seconds, and nobody reads what it prints.
     */
    public function handle(ProjectPlugin $projectPlugin, Actor $actor): void
    {
        $projectPlugin->dashboard?->releaseButton($actor);
    }
}
