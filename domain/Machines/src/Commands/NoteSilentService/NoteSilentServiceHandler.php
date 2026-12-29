<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\NoteSilentService;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Models\MachineKeys;

/**
 * Tells the pages once that the service is silent.
 */
#[Handles(NoteSilentServiceCommand::class)]
final readonly class NoteSilentServiceHandler extends CommandHandler
{
    /**
     * Notes the silence, when it still holds.
     */
    public function handle(): void
    {
        foreach (MachineKeys::kept() as $keys) {
            $keys->noteSilence();
        }
    }
}
