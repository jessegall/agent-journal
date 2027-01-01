<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PublishArtifact;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Artifacts\Data\ArtifactTieData;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Dto\InProgressMark;
use Domain\Artifacts\Dto\SystemSwitch;
use Domain\Artifacts\Jobs\DockNewArtifact;
use Domain\Artifacts\Jobs\EndArtifactProgressLater;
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

#[Handles(PublishArtifactCommand::class)]
final readonly class PublishArtifactHandler extends CommandHandler
{
    public function __construct(
        private ArtifactVersionWriter $versions,
        private ArtifactVersionFiles $files,
        private StillRules $rules,
        private InteractionFinder $interactions,
        private WaitingReleases $releases,
    ) {}

    /**
     * Makes the next version from the files of the one it is based on and those of the command, and docks the card of the
     * artifact with the first one.
     *
     * @param  PublishArtifactCommand  $command
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @return Generator<int, DockNewArtifact|EndArtifactProgressLater|MakeStillScreens|MakeArtifactRelease, mixed, Artifact>
     */
    public function handle(PublishArtifactCommand $command, Artifact $artifact, Actor $actor): Generator
    {
        foreach ($command->system as $switch) {
            $this->switchTo($artifact, $switch);
        }

        $base = $artifact->filesAt($command->basedOn)->all();

        $next = NextVersionData::from([
            'basedOn' => $command->basedOn,
            'change' => $command->change,
        ]);

        $version = $this->versions->next($artifact, $actor, $next, new Some($base));
        $carried = $command->carriedFrom($base);
        $attached = $this->files->attach($command, $artifact, $actor, $version);

        ArtifactFile::carry($carried, $version, $attached);

        foreach ($attached as $file) {
            if ($file->upload_id->isDefined()) {
                $artifact->noteChatFile($file);
            }
        }

        $artifact->announceVersion();

        if ($version->number === 1) {
            yield new DockNewArtifact($artifact->id);
        }

        $makesScreens = $version->addScreens($command->screens, $this->rules->number());

        $digests = ArtifactFile::digestsOf([...array_values($carried), ...$attached]);
        $screens = $version->screenNames();

        $version->noteInteractions($this->interactions->searched($artifact->type, $digests, $screens));

        $mark = InProgressMark::from($actor->actorId(), $command->inProgress);

        if ($mark->screens === []) {
            $artifact->clearInProgress();
        } else {
            $version->noteInProgress($mark);

            $artifact->markInProgress($mark);

            yield new EndArtifactProgressLater($artifact->id, $artifact->version, $mark->until);
        }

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

    /**
     * Draws the artifact with the design system from here on, or without one.
     */
    private function switchTo(Artifact $artifact, SystemSwitch $switch): void
    {
        foreach ($switch->system as $found) {
            $tie = ArtifactTieData::from(['version' => $found->version]);

            $artifact->tieTo($found->system, $tie);

            return;
        }

        $artifact->untie();
    }
}
