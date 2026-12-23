<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteOutdatedIntegrationChange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationChange;

/**
 * Deletes the change when it is still outdated once it is locked; one that was touched meanwhile stays.
 */
#[Handles(DeleteOutdatedIntegrationChangeCommand::class)]
final readonly class DeleteOutdatedIntegrationChangeHandler extends CommandHandler
{
    /**
     * Deletes the change, and gives back whether it was outdated and so was deleted.
     */
    public function handle(DeleteOutdatedIntegrationChangeCommand $command, IntegrationChange $change): bool
    {
        if (! $change->isOutdated()) {
            return false;
        }

        $change->delete();

        return true;
    }
}
