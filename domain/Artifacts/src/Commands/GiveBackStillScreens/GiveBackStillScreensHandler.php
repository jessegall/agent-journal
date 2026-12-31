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
     * Gives them back, and says when a version is done or was remade as its last screens are given up.
     */
    public function handle(GiveBackStillScreensCommand $command): void
    {
        $given = ArtifactScreen::giveBack($command->screenIds);

        foreach ($this->versionsOf($given->again) as $version) {
            $version->root->announceRemade($version);
        }

        $pending = ArtifactScreen::pendingVersionsAmong($given->first);

        foreach ($this->versionsOf($given->first) as $version) {
            if (! in_array($version->id, $pending, true)) {
                $version->root->announceScreens($version);
            }
        }
    }

    /**
     * @param  list<string>  $ids
     * @return iterable<ArtifactVersion>
     */
    private function versionsOf(array $ids): iterable
    {
        return $this->keptVersions($ids);
    }

    /**
     * The versions with the ids.
     *
     * @param  list<string>  $ids
     * @return iterable<int, ArtifactVersion>
     */
    private function keptVersions(array $ids): iterable
    {
        if ($ids === []) {
            return [];
        }

        return ArtifactVersion::queryUnder(Artifact::query())->whereKey($ids)->get();
    }
}
