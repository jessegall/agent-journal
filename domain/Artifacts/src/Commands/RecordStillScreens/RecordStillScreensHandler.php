<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RecordStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ScreenFault;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\WaitingReleases;
use Generator;

#[Handles(RecordStillScreensCommand::class)]
final readonly class RecordStillScreensHandler extends CommandHandler
{
    /**
     * The most milliseconds all screens of a version take together.
     */
    private const int PUBLISH_MILLISECOND_LIMIT = 100_000;

    public function __construct(private WaitingReleases $releases) {}

    /**
     * Records each, gives up a version that took too long, says when a version is done or screens were remade, starts the
     * copy that waited for them and asks for the next ones of the actor.
     *
     * @param  RecordStillScreensCommand  $command
     * @return Generator<int, MakeStillScreens|MakeArtifactRelease>
     */
    public function handle(RecordStillScreensCommand $command): Generator
    {
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($command->versionId)->option();

        $claimed = ArtifactScreen::query()->claimedBy($command->claimId)->get()->keyBy('id');

        // A screen made before is made again for a viewer, and its publisher was told then.
        $isRemake = $claimed->contains(static fn (ArtifactScreen $screen): bool => $screen->left_out !== null);

        foreach ($command->outcomes as $outcome) {
            $isRecorded = Option::fromValue($claimed->get($outcome->screenId))
                ->filter(static fn (ArtifactScreen $screen): bool => $screen->record(
                    $outcome,
                    $command->claimId,
                    $command->rules,
                ))
                ->isDefined();

            foreach ($outcome->fileDigest as $digest) {
                $owner = $version->filter(static fn (): bool => $isRecorded);

                ArtifactFile::finished($command->actorId, $digest, $outcome->fileSize, $owner);
            }
        }

        yield from $this->finish($isRemake, $version);

        if (ArtifactScreen::query()->waitingFor($command->actorId)->exists()) {
            yield new MakeStillScreens($command->actorId);
        }
    }

    /**
     * @param  bool  $isRemake
     * @param  Option<ArtifactVersion>  $version
     * @return Generator<int, MakeArtifactRelease>
     */
    private function finish(bool $isRemake, Option $version = new None()): Generator
    {
        foreach ($version as $made) {
            if ((int) ArtifactScreen::query()->forVersion($made->id)->sum('took_ms') > self::PUBLISH_MILLISECOND_LIMIT) {
                ArtifactScreen::giveUp($made->id, ScreenFault::TookTooLong->value);
            }

            yield from $this->releases->ofDrawn($made->asResource());

            if ($isRemake) {
                $made->root->announceRemade($made);

                continue;
            }

            $pending = ArtifactScreen::query()->pendingFor($made->actor_id)->where('version_id', $made->id);

            if (! $pending->exists()) {
                $made->root->announceScreens($made);
            }
        }
    }
}
