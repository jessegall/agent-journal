<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RestoreArtifactVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactVersionFiles;
use Domain\Artifacts\Support\ArtifactVersionWriter;
use Domain\Artifacts\Support\InteractionFinder;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\Support\WaitingReleases;
use Generator;

#[Handles(RestoreArtifactVersionCommand::class)]
final readonly class RestoreArtifactVersionHandler extends CommandHandler
{
    public function __construct(
        private ArtifactVersionWriter $versions,
        private ArtifactVersionFiles $files,
        private StillRules $rules,
        private InteractionFinder $interactions,
        private WaitingReleases $releases,
    ) {}

    /**
     * Makes a new version with the files of the old one.
     *
     * @param  RestoreArtifactVersionCommand  $command
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @return Generator<int, MakeStillScreens|MakeArtifactRelease, mixed, Artifact>
     */
    public function handle(RestoreArtifactVersionCommand $command, Artifact $artifact, Actor $actor): Generator
    {
        $files = $this->files->keptAt($artifact, $command->version);
        $restored = $artifact->versionNumbered($command->version)->get();
        $screens = $restored->screenPlans();
        $change = __('artifacts.version.brought_back', ['version' => $command->version]);

        $next = NextVersionData::from([
            'basedOn' => $command->basedOn,
            'change' => $change,
        ]);

        $artifact->tieAs($restored);

        $version = $this->versions->next($artifact, $actor, $next);

        ArtifactFile::carry($files, $version);

        $artifact->announceVersion();

        $artifact->clearInProgress();

        $makesScreens = $version->addScreens($screens, $this->rules->number());

        $digests = $version->digests();
        $screens = $version->screenNames();

        $version->noteInteractions($this->interactions->searched($artifact->type, $digests, $screens));

        yield from $this->releases->ofArtifact($artifact->id);

        if ($makesScreens) {
            yield new MakeStillScreens($version->actor_id);
        }

        // No job says that screens are made when every one is taken over from an earlier version.
        if ($version->hasOnlyMadeScreens()) {
            $artifact->announceScreens($version);
        }

        $this->versions->trim($artifact);

        return $artifact;
    }
}
