<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndProjectCheckout;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\Jobs\UndockEndedCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Generator;

#[Handles(EndProjectCheckoutCommand::class)]
final readonly class EndProjectCheckoutHandler extends CommandHandler
{
    /**
     * The ended checkout; its actor works in the folder chosen before it, if it holds one.
     *
     * @param  EndProjectCheckoutCommand  $command
     * @param  Project  $project
     * @return Generator<int, UndockEndedCheckout|RemoveAbandonedWorktree, mixed, ProjectCheckout>
     */
    public function handle(EndProjectCheckoutCommand $command, Project $project): Generator
    {
        $checkout = $project->getCheckout($command->checkoutId);

        if ($checkout->isActive()) {
            $checkout->end($project);

            yield new UndockEndedCheckout($checkout->id);
        }

        if ($checkout->isUnusedWorktree()) {
            yield RemoveAbandonedWorktree::of($checkout->asResource());
        }

        return $checkout;
    }
}
