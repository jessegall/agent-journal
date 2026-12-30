<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RestoreArtifactVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactVersionFiles;
use Domain\Artifacts\Support\ArtifactVersionWriter;
use Domain\Artifacts\Support\StillRules;
use Generator;

#[Handles(RestoreArtifactVersionCommand::class)]
final readonly class RestoreArtifactVersionHandler extends CommandHandler
{
    public function __construct(
        private ArtifactVersionWriter $versions,
        private ArtifactVersionFiles $files,
        private StillRules $rules,
    ) {}

    /**
     * Makes a new version with the files of the old one.
     *
     * @param  RestoreArtifactVersionCommand  $command
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @return Generator<int, MakeStillScreens, mixed, Artifact>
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

        if ($version->addScreens($screens, $this->rules->number())) {
            yield new MakeStillScreens($version->actor_id);
        }

        $this->versions->trim($artifact);

        return $artifact;
    }
}
