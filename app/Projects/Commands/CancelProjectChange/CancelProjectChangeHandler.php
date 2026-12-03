<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectChange;

use App\Agents\Models\AgentProjectChange;
use App\Bus\Contracts\CommandHandler;

final readonly class CancelProjectChangeHandler implements CommandHandler
{
    public function handle(CancelProjectChangeCommand $command): void
    {
        $change = AgentProjectChange::findLockedOpenWithId($command->agentId, $command->changeId);

        if ($change === null) {
            return;
        }

        $change->cancel();
    }
}
