<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordFirstMessageFailure;

use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\FirstMessageDelivery;

final readonly class RecordFirstMessageFailureHandler implements CommandHandler
{
    public function handle(RecordFirstMessageFailureCommand $command): void
    {
        FirstMessageDelivery::create($command->agentId, $command->inboxId, $command->body, $command->failure);
    }
}
