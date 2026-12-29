<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\TryStillScreenAgain;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Generator;

#[Handles(TryStillScreenAgainCommand::class)]
final readonly class TryStillScreenAgainHandler extends CommandHandler
{
    /**
     * Lets a screen of the artifact wait again and asks for it, when it was given up.
     *
     * @param  TryStillScreenAgainCommand  $command
     * @param  Artifact  $artifact
     * @return Generator<int, MakeStillScreens>
     */
    public function handle(TryStillScreenAgainCommand $command, Artifact $artifact): Generator
    {
        $screen = ArtifactScreen::query()->forArtifact($artifact->id)->whereKey($command->screenId)->firstOrFail();

        if (! $screen->wasGivenUp() || ! $screen->makeAnew()) {
            return;
        }

        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($screen->version_id)->firstOrFail();

        $artifact->announceScreenTriedAgain();

        yield new MakeStillScreens($version->actor_id);
    }
}
