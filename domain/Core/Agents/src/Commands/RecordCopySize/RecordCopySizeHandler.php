<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordCopySize;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Models\Agent;

#[Handles(RecordCopySizeCommand::class)]
final readonly class RecordCopySizeHandler extends CommandHandler
{
    /**
     * Keeps how much room the agent's copy takes.
     */
    public function handle(RecordCopySizeCommand $command, Agent $agent): void
    {
        $agent->recordCopySize($command->bytes);
    }
}
