<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\FinishArtifactRelease;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\ReleaseManifestData;
use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactReleaseScreen;
use Domain\Artifacts\Support\ReleaseManifest;
use Generator;

#[Handles(FinishArtifactReleaseCommand::class)]
final readonly class FinishArtifactReleaseHandler extends CommandHandler
{
    public function __construct(private ReleaseManifest $manifest) {}

    /**
     * Keeps the files and the manifest; a copy that was given up meanwhile has its folder removed.
     *
     * @param  FinishArtifactReleaseCommand  $command
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function handle(FinishArtifactReleaseCommand $command): Generator
    {
        $found = ArtifactRelease::findById($command->releaseId);

        if ($found->isEmpty()) {
            yield new RemoveReleaseFolder($command->releaseId);

            return;
        }

        $release = $found->get();

        // Another run of the job may have finished it, whose files stay.
        if (! $release->isPreparing()) {
            if ($release->state->is(ReleaseState::Failed)) {
                yield new RemoveReleaseFolder($command->releaseId);
            }

            return;
        }

        foreach ($command->screens as $screen) {
            ArtifactReleaseScreen::create($release->id, $screen);
        }

        $bytes = array_sum(array_map(static fn (ReleaseScreen $screen): int => $screen->length, $command->screens));

        $hash = $this->manifest->of($release->asResource(), $command->screens, $command->play);
        $manifest = ReleaseManifestData::from(['manifestHash' => $hash]);

        $artifact = Artifact::query()->findOrFail($release->artifact_id);

        $release->finish($artifact, $manifest, $bytes, $command->play);
    }
}
