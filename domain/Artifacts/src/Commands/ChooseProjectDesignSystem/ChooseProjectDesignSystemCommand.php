<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ChooseProjectDesignSystem;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsDomain;

/**
 * Chooses the design system of one project.
 *
 * @extends ArtifactCommand<void>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class ChooseProjectDesignSystemCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public ChooseSystemData $data,
    ) {}
}
