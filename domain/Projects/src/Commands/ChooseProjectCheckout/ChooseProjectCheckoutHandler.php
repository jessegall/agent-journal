<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChooseProjectCheckout;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;

#[Handles(ChooseProjectCheckoutCommand::class)]
final readonly class ChooseProjectCheckoutHandler extends CommandHandler
{
    /**
     * The checkout its actor works in now.
     */
    public function handle(ChooseProjectCheckoutCommand $command, Project $project): ProjectCheckout
    {
        $checkout = $project->getCheckout($command->checkoutId);

        $checkout->choose($project);

        return $checkout;
    }
}
