<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemakeStillScreen;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\StillRules;
use Generator;

#[Handles(RemakeStillScreenCommand::class)]
final readonly class RemakeStillScreenHandler extends CommandHandler
{
    public function __construct(private StillRules $rules) {}

    /**
     * Lets the screen wait again and asks for it, when it is still stale.
     *
     * @param  RemakeStillScreenCommand  $command
     * @return Generator<int, MakeStillScreens>
     */
    public function handle(RemakeStillScreenCommand $command): Generator
    {
        $screen = ArtifactScreen::query()->findOrFail($command->screenId);

        if (! $screen->isStale($this->rules->number()) || ! $screen->makeAnew()) {
            return;
        }

        // The old file goes with the next sweep, as no version names it any more.
        foreach ($screen->file_digest as $digest) {
            ArtifactFile::detachFinished($screen->version_id, $digest);
        }

        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($screen->version_id)->firstOrFail();

        yield new MakeStillScreens($version->actor_id);
    }
}
