<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndProjectCheckout;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;

#[Handles(EndProjectCheckoutCommand::class)]
final readonly class EndProjectCheckoutHandler extends CommandHandler
{
    /**
     * The ended checkout; its actor works in the folder chosen before it, if it holds one.
     */
    public function handle(EndProjectCheckoutCommand $command, Project $project): ProjectCheckout
    {
        $checkout = $project->getCheckout($command->checkoutId);

        $checkout->end($project);

        return $checkout;
    }
}
