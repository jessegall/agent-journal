<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Commands\RecordToolRefusal\RecordToolRefusalCommand;
use App\Engine\Sessions\Data\ToolRefusalData;
use App\Mcp\Events\ToolRefused;

/**
 * Records a journal tool's refusal on the request of the run that called it, so its activity shows it refused.
 */
final readonly class RecordRefusedToolCall
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the refusal on the run of the call.
     */
    public function handle(ToolRefused $refused): void
    {
        $data = ToolRefusalData::from([
            'toolName' => $refused->toolName,
            'reason' => $refused->reason,
        ]);

        $this->commands->dispatch(new RecordToolRefusalCommand($refused->origin->runId, $data));
    }
}
