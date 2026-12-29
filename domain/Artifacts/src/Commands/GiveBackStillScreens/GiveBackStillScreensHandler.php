<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\GiveBackStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\ArtifactScreen;

#[Handles(GiveBackStillScreensCommand::class)]
final readonly class GiveBackStillScreensHandler extends CommandHandler
{
    /**
     * Gives them back.
     */
    public function handle(GiveBackStillScreensCommand $command): void
    {
        ArtifactScreen::giveBack($command->screenIds);
    }
}
