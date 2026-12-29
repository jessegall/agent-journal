<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\HearConnectionService;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Models\MachineKeys;

/**
 * Keeps the time, once a minute at most.
 */
#[Handles(HearConnectionServiceCommand::class)]
final readonly class HearConnectionServiceHandler extends CommandHandler
{
    /**
     * Keeps the time.
     */
    public function handle(): void
    {
        foreach (MachineKeys::kept() as $keys) {
            $keys->hearService();
        }
    }
}
