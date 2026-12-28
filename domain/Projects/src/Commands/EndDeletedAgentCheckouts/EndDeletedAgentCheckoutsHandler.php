<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndDeletedAgentCheckouts;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\ProjectCheckout;

#[Handles(EndDeletedAgentCheckoutsCommand::class)]
final readonly class EndDeletedAgentCheckoutsHandler extends CommandHandler
{
    /**
     * Ends each checkout of the agent that is no copy of its own.
     */
    public function handle(EndDeletedAgentCheckoutsCommand $command): void
    {
        $checkouts = ProjectCheckout::query()->forActor($command->actorId)->notEnded()->inFolderOfOthers();

        foreach ($checkouts->inPartsById() as $checkout) {
            $checkout->end($checkout->project);
        }
    }
}
