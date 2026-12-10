<?php

declare(strict_types=1);

namespace App\Http\Controllers\Communication;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Controllers\Communication\Concerns\ResponsesMessageCommands;
use App\Http\Requests\Communication\SendMessageRequest;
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
