<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\TryStillScreenAgain;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Models\Artifact;

/**
 * Has a screen made again that was given up after too many tries.
 *
 * @extends ArtifactCommand<void>
 */
#[PageCommand]
#[Policy(Artifact::class, Authorize::Update)]
final readonly class TryStillScreenAgainCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public string $screenId,
    ) {}
}
