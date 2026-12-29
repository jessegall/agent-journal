<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RestoreArtifactVersion;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Brings an older version of an artifact back as a new one.
 *
 * @extends ArtifactCommand<ArtifactResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(Artifact::class, Authorize::Update)]
final readonly class RestoreArtifactVersionCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $artifactId
     * @param  int  $version  the one to bring back
     * @param  int  $basedOn  the version that is the newest now
     */
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public int $version,
        public int $basedOn,
    ) {}
}
