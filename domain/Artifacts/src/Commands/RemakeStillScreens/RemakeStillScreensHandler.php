<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemakeStillScreens;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\StillRules;
use Generator;

#[Handles(RemakeStillScreensCommand::class)]
final readonly class RemakeStillScreensHandler extends CommandHandler
{
    public function __construct(private StillRules $rules) {}

    /**
     * Takes over what was made of the same source meanwhile, or else lets each stale screen wait again and asks once for
     * those of each actor.
     *
     * @param  RemakeStillScreensCommand  $command
     * @return Generator<int, MakeStillScreens, mixed, bool>
     */
    public function handle(RemakeStillScreensCommand $command): Generator
    {
        $number = $this->rules->number();

        $screens = ArtifactScreen::query()->whereKey($command->screenIds)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)
            ->get()->filter(static fn (ArtifactScreen $screen): bool => $screen->isStale($number));

        if ($screens->isEmpty()) {
            return false;
        }

        $versions = ArtifactVersion::queryUnder(Artifact::query())->whereKey($screens->pluck('version_id')->unique()->all())
            ->get()->keyBy('id');

        $tookOver = [];
        $actors = [];

        foreach ($screens as $screen) {
            $version = $versions->get($screen->version_id);

            if ($version === null) {
                continue;
            }

            if ($version->takeOverMade($screen, $number)) {
                $tookOver[$version->id] = $version;

                continue;
            }

            if (! $screen->makeAnew()) {
                continue;
            }

            // The old file goes with the next sweep, as no version names it any more.
            foreach ($screen->file_digest as $digest) {
                ArtifactFile::detachFinished($screen->version_id, $digest);
            }

            $actors[$version->actor_id] = $version->actor_id;
        }

        foreach ($tookOver as $version) {
            $version->root->announceRemade($version);
        }

        foreach ($actors as $actorId) {
            yield new MakeStillScreens($actorId);
        }

        return $actors !== [];
    }
}
