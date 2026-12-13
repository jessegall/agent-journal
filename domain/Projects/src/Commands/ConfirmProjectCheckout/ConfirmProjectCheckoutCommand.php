<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ConfirmProjectCheckout;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;

/**
 * Confirms that a project's checkout is ready to work in.
 */
final readonly class ConfirmProjectCheckoutCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectCheckout::class)]
        public string $checkoutId,
        public string $operationId,
        public string $generationId,
        public ConfirmProjectCheckoutData $data,
    ) {}
}
