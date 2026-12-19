<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndProjectCheckout;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectCheckoutResource;

/**
 * Takes a project folder away from the actor that holds it; a separate copy's files stay in the project.
 *
 * @extends ProjectCommand<ProjectCheckoutResource>
 */
final readonly class EndProjectCheckoutCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $checkoutId,
    ) {}
}
