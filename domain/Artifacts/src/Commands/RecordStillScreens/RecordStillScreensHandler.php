<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RecordStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Enums\ScreenFault;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Generator;

#[Handles(RecordStillScreensCommand::class)]
final readonly class RecordStillScreensHandler extends CommandHandler
{
    /**
     * The most milliseconds all screens of a version take together.
     */
    private const int PUBLISH_MILLISECOND_LIMIT = 100_000;

    /**
     * Records each, gives up a version that took too long, says when a version is done and asks for the next ones of the
     * actor.
     *
     * @param  RecordStillScreensCommand  $command
     * @return Generator<int, MakeStillScreens>
     */
    public function handle(RecordStillScreensCommand $command): Generator
    {
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($command->versionId)->option();

        // A screen made before is made again for a viewer, and its publisher was told then.
        $isRemake = ArtifactScreen::query()->claimedBy($command->claimId)->whereNotNull('left_out')->exists();

        foreach ($command->outcomes as $outcome) {
            $isRecorded = $this->isRecorded($command, $outcome);

            foreach ($outcome->fileDigest as $digest) {
                $owner = $version->filter(static fn (): bool => $isRecorded);

                ArtifactFile::finished($command->actorId, $digest, $outcome->fileSize, $owner);
            }
        }

        $this->finish($isRemake, $version);

        if (ArtifactScreen::query()->waitingFor($command->actorId)->exists()) {
            yield new MakeStillScreens($command->actorId);
        }
    }

    /**
     * Records the outcome on its screen, when the claim still holds it.
     */
    private function isRecorded(RecordStillScreensCommand $command, ScreenOutcome $outcome): bool
    {
        return array_any(
            ArtifactScreen::query()->claimedBy($command->claimId)->whereKey($outcome->screenId)->get()->all(),
            static fn (ArtifactScreen $screen): bool => $screen->record($outcome, $command->claimId, $command->rules),
        );
    }

    /**
     * @param  bool  $isRemake
     * @param  Option<ArtifactVersion>  $version
     * @return void
     */
    private function finish(bool $isRemake, Option $version = new None()): void
    {
        foreach ($version as $made) {
            if ((int) ArtifactScreen::query()->forVersion($made->id)->sum('took_ms') > self::PUBLISH_MILLISECOND_LIMIT) {
                ArtifactScreen::giveUp($made->id, ScreenFault::TookTooLong->value);
            }

            $pending = ArtifactScreen::query()->pendingFor($made->actor_id)->where('version_id', $made->id);

            if (! $isRemake && ! $pending->exists()) {
                $made->root->announceScreens($made);
            }
        }
    }
}
