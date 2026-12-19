<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RestartProjectCheckout;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectCheckoutResource;

/**
 * Prepares a checkout again after the work that prepared it failed.
 *
 * @extends ProjectCommand<ProjectCheckoutResource>
 */
final readonly class RestartProjectCheckoutCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $checkoutId,
    ) {}
}
