<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PrepareArtifactRelease;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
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

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public int $version,
    ) {}
}
