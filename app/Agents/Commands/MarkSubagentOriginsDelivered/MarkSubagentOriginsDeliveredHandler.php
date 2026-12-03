<?php

declare(strict_types=1);

namespace App\Agents\Commands\MarkSubagentOriginsDelivered;

use App\Agents\Models\SubagentOrigin;
use App\Bus\Contracts\CommandHandler;

final readonly class MarkSubagentOriginsDeliveredHandler implements CommandHandler
{
    public function handle(MarkSubagentOriginsDeliveredCommand $command): void
    {
        foreach (SubagentOrigin::findLockedWithKeys($command->workKeys) as $origin) {
            $origin->markDelivered();
        }
    }
}
