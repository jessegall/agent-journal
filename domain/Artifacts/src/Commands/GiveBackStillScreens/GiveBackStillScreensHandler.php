<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\GiveBackStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\WaitingReleases;
use Generator;

#[Handles(GiveBackStillScreensCommand::class)]
final readonly class GiveBackStillScreensHandler extends CommandHandler
{
    public function __construct(private WaitingReleases $releases) {}

    /**
     * Gives them back, says when a version is done or was remade as its last screens are given up, and starts the copy
     * that waited for them.
     *
     * @param  GiveBackStillScreensCommand  $command
     * @return Generator<int, MakeArtifactRelease>
     */
    public function handle(GiveBackStillScreensCommand $command): Generator
    {
        $given = ArtifactScreen::giveBack($command->screenIds);

        foreach ($this->versionsOf($given->again) as $version) {
            $version->root->announceRemade($version);

            yield from $this->releases->ofDrawn($version->asResource());
        }

        $pending = ArtifactScreen::pendingVersionsAmong($given->first);

        foreach ($this->versionsOf($given->first) as $version) {
            if (! in_array($version->id, $pending, true)) {
                $version->root->announceScreens($version);

                yield from $this->releases->ofDrawn($version->asResource());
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
