<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ApproveDesignSystemRules;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Models\Artifact;

/**
 * Says yes to the rules of one version of a design system, after reading them.
 *
 * @extends ArtifactCommand<void>
 */
#[PageCommand]
#[Policy(Artifact::class, Authorize::Read)]
final readonly class ApproveDesignSystemRulesCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public ApproveRulesData $data,
    ) {}
}
