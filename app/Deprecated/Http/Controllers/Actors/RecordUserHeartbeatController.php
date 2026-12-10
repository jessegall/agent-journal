<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Actors;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Sessions\Commands\RecordUserHeartbeat\RecordUserHeartbeatCommand;
use Illuminate\Http\Response;

/**
 * Records the signed-in user's heartbeat from an open viewer; the server takes the user and the time.
 *
 * @deprecated
 */
final readonly class RecordUserHeartbeatController
{
    #[DispatchesCommand(RecordUserHeartbeatCommand::class)]
    public function __invoke(CommandBus $commands): Response
    {
        $commands->run(new RecordUserHeartbeatCommand());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
