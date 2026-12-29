<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\UseDesignSystemVersion;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\UseSystemVersionData;
use Domain\Artifacts\Models\Artifact;

/**
 * Takes over the values and components of the newest version of a design system, where the person chose it.
 *
 * @extends ArtifactCommand<void>
 */
#[PageCommand]
#[Policy(Artifact::class, Authorize::Read)]
final readonly class UseDesignSystemVersionCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public UseSystemVersionData $data,
    ) {}
}
