<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PrepareArtifactRelease;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactReleaseResource;

/**
 * Starts the frozen copy of a version a person wants to review before sharing it.
 *
 * @extends ArtifactCommand<ArtifactReleaseResource>
 */
final readonly class PrepareArtifactReleaseCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $artifactId
     * @param  int  $version
     * @param  Option<string>  $replaces  the open review the person gave up for this one
     */
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public int $version,
        public Option $replaces = new None(),
    ) {}
}
