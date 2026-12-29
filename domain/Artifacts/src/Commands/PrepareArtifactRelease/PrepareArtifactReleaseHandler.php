<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PrepareArtifactRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkSharer;
use Domain\Artifacts\Support\StillRules;

#[Handles(PrepareArtifactReleaseCommand::class)]
final readonly class PrepareArtifactReleaseHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer, private StillRules $rules) {}

    /**
     * Starts the copy for the address links open at now.
     */
    public function handle(PrepareArtifactReleaseCommand $command, Actor $actor, Artifact $artifact): ArtifactRelease
    {
        $person = $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());
        $version = $artifact->versionNumbered($command->version)
            ->getOrThrow(ArtifactRefused::versionMissing($command->version));

        $address = ArtifactLinkLease::runningAddress()->getOrThrow(LinkRefused::noAddress());

        return ArtifactRelease::create($artifact, $person, $version->number, $address, $this->rules->number());
    }
}
