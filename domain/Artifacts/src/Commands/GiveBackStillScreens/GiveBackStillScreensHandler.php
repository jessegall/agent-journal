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
        ['first' => $first, 'again' => $again] = ArtifactScreen::giveBack($command->screenIds);

        foreach ($this->versionsOf($again) as $version) {
            $version->root->announceRemade($version);
        }

        foreach ($this->versionsOf($first) as $version) {
            if (! ArtifactScreen::query()->pendingFor($version->actor_id)->where('version_id', $version->id)->exists()) {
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
        return $ids === [] ? [] : ArtifactVersion::queryUnder(Artifact::query())->whereKey($ids)->get();
    }
}
