<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PreviewArtifactRelease;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;

/**
 * Lets a person open a copy for ten minutes, as a visitor would, to see it play.
 *
 * @extends ArtifactCommand<void>
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class PreviewArtifactReleaseCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public string $releaseId,
        public string $previewDigest,
    ) {}
}
