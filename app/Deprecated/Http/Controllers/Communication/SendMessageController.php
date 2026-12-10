<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Communication;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Controllers\Communication\Concerns\ResponsesMessageCommands;
use App\Deprecated\Http\Requests\Communication\SendMessageRequest;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Illuminate\Http\JsonResponse;

/**
 * @deprecated
 */
final readonly class SendMessageController
{
    use ResponsesMessageCommands;

    #[DispatchesCommand(SendMessageCommand::class)]
    public function __invoke(SendMessageRequest $request, CommandBus $commands): JsonResponse
    {
        return $this->respondWithNewMessage($commands, $request->command());
    }
}
