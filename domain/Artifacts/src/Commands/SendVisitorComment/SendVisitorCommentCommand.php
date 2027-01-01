<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SendVisitorComment;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;

/**
 * Sends a comment a visitor wrote to the agent of the artifact.
 *
 * @extends ArtifactCommand<void>
 */
#[Atomic]
#[PageCommand]
#[Policy(Artifact::class, Authorize::Use)]
final readonly class SendVisitorCommentCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public string $commentId,
    ) {}
}
