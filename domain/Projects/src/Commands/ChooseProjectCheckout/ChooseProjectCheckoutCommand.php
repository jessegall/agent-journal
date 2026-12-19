<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChooseProjectCheckout;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectCheckoutResource;

/**
 * Has the actor of a project folder it holds work in that one from its next turn on.
 *
 * @extends ProjectCommand<ProjectCheckoutResource>
 */
final readonly class ChooseProjectCheckoutCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $checkoutId,
    ) {}
}
