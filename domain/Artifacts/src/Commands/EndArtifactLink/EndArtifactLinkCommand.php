<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\EndArtifactLink;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\ArtifactLinkEndData;
use Domain\Artifacts\Models\Artifact;

/**
 * Ends the link of an artifact a person saw, and no newer one.
 *
 * @extends ArtifactCommand<ArtifactLinkEndData>
 */
final readonly class EndArtifactLinkCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public int $generation,
    ) {}
}
