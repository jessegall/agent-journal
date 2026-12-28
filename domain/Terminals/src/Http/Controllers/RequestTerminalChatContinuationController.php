<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Http\Requests\RequestTerminalChatContinuationRequest;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Support\RestartCodeStore;
use Illuminate\Http\JsonResponse;

/**
 * Requests to go on with an offline chat of the folder from a terminal: answers the code the terminal shows, the secret it
 * goes on with once allowed, and the page where the owner allows it.
 */
final readonly class RequestTerminalChatContinuationController
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private ChatAgentReader $chatAgents,
        private RestartCodeStore $restartCodes,
    ) {}

    /**
     * Lets the chat wait for its owner, and answers what the terminal needs to go on once allowed. A terminal that starts
     * again with its code is allowed at once.
     */
    public function __invoke(RequestTerminalChatContinuationRequest $request): JsonResponse
    {
        $chat = $request->chat();
        $restartCode = $request->restartCode();

        foreach ($restartCode as $code) {
            $this->restartCodes->assertGiven($chat->id, $code);
        }

        $values = $this->chatAgents->valuesOf($chat->asResource());

        $machine = $request->machine();
        $isAllowed = $restartCode->isDefined();
        $issued = RequestTerminalChatContinuationCommand::issue($chat->id, $machine, $isAllowed);
        $command = $issued->command;

        $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

        $this->restartCodes->forget($chat->id);

        return new JsonResponse([
            'code' => $command->data->continueCode,
            'secret' => $issued->secret->getValue(),
            'address' => route('chats.show', $chat->inbox_id),
            'version' => $chat->version,
            'values' => [
                ...$values,
                'previousRun' => $chat->driver_run_id,
            ],
        ]);
    }
}
