<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemoveAllVisitorComments;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;

/**
 * Deletes every comment visitors wrote on an artifact.
 *
 * @extends ArtifactCommand<void>
 */
#[PageCommand]
#[Policy(Artifact::class, Authorize::Use)]
final readonly class RemoveAllVisitorCommentsCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
    ) {}
}
