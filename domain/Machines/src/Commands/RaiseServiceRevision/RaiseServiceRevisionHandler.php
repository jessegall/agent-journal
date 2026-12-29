<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RaiseServiceRevision;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Models\MachineKeys;

/**
 * Counts the revision up in the row of the keys.
 */
#[Handles(RaiseServiceRevisionCommand::class)]
final readonly class RaiseServiceRevisionHandler extends CommandHandler
{
    /**
     * Counts it up, for a journal that has its keys.
     */
    public function handle(): void
    {
        foreach (MachineKeys::kept() as $keys) {
            $keys->raiseRevision();
        }
    }
}
