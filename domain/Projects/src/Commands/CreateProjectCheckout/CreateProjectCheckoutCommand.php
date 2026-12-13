<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectCheckout;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Models\Project;

/**
 * Gives the actor the project's own folder or a separate copy to work in, and ends the checkout it had on the project.
 */
final readonly class CreateProjectCheckoutCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public CreateProjectCheckoutData $data,
    ) {}
}
