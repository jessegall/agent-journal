<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ConfirmProjectCheckout;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;

#[Handles(ConfirmProjectCheckoutCommand::class)]
final readonly class ConfirmProjectCheckoutHandler extends CommandHandler
{
    /**
     * The checkout, ready to work in.
     */
    public function handle(ConfirmProjectCheckoutCommand $command, Project $project, ProjectCheckout $checkout, ConfirmProjectCheckoutData $data): ProjectCheckout
    {
        $operation = $project->getOperation($command->operationId);

        $checkout->confirm($project, $operation, $command->generationId, $data);

        return $checkout;
    }
}
