<?php

declare(strict_types=1);

namespace App\Http\Controllers\Actors;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Sessions\Commands\RecordUserHeartbeat\RecordUserHeartbeatCommand;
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
