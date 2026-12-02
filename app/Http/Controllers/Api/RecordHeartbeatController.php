<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Agents\Commands\RecordHeartbeat\RecordHeartbeatCommand;
use App\Api\Agents\RecordHeartbeatPayload;
use App\Api\Data\ApiAccepted;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Support\AgentContext;

/**
 * Records the calling session's heartbeat.
 */
final readonly class RecordHeartbeatController
{
    #[Dispatches(RecordHeartbeatCommand::class)]
    public function __invoke(RecordHeartbeatPayload $call, AgentContext $context, CommandBus $commands): ApiAccepted
    {
        $commands->run(new RecordHeartbeatCommand($context->sessionId));

        return new ApiAccepted();
    }
}
