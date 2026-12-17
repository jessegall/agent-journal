<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndNativeCheckout;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\ProjectCheckout;

#[Handles(EndNativeCheckoutCommand::class)]
final readonly class EndNativeCheckoutHandler extends CommandHandler
{
    /**
     * Ends the child's share for the run when it is still active.
     */
    public function handle(EndNativeCheckoutCommand $command): void
    {
        $shares = ProjectCheckout::query()
            ->sharedForOccurrence($command->childActorId, $command->occurrence)
            ->lockForUpdate()
            ->get();

        foreach ($shares->filter->isActive() as $share) {
            $share->end($share->project);
        }
    }
}
