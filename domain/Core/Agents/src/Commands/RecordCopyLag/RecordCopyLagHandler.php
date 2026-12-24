<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordCopyLag;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(RecordCopyLagCommand::class)]
final readonly class RecordCopyLagHandler extends CommandHandler
{
    /**
     * Keeps how far the agent's copy lies behind.
     */
    public function handle(RecordCopyLagCommand $command, Agent $agent): void
    {
        $agent->fallBehind($command->lag);
    }
}
