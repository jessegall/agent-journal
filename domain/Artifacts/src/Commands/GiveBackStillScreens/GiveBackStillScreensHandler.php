<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\GiveBackStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;

#[Handles(GiveBackStillScreensCommand::class)]
final readonly class GiveBackStillScreensHandler extends CommandHandler
{
    /**
     * Gives them back, and says when a version is done as its last screens are given up.
     */
    public function handle(GiveBackStillScreensCommand $command): void
    {
        $ended = ArtifactScreen::giveBack($command->screenIds);

        if ($ended === []) {
            return;
        }

        foreach (ArtifactVersion::queryUnder(Artifact::query())->whereKey($ended)->get() as $version) {
            if (! ArtifactScreen::query()->pendingFor($version->actor_id)->where('version_id', $version->id)->exists()) {
                $version->root->announceScreens($version);
            }
        }
    }
}
