<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\AskTerminalRunToLeave\AskTerminalRunToLeaveCommand;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Http\Requests\RequestTerminalChatContinuationRequest;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\MachineMark;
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
    ) {}

    /**
     * Lets the chat wait for its owner, and answers what the terminal needs to go on once allowed.
     */
    public function __invoke(RequestTerminalChatContinuationRequest $request): JsonResponse
    {
        $chat = $request->chat();

        $machineStart = MachineMark::startIn($request);
        $machineMark = MachineMark::in($request);

        if ($machineStart->isDefined() && $machineMark->isDefined() && $chat->is_connected) {
            $command = new EndQuietTerminalRunCommand($chat->id, machineMark: $machineMark, machineStart: $machineStart);

            $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

            $chat->refresh();
        }

        // Two programs never write one session: the terminal asks again until the one without a window ended.
        if ($chat->isOpen() && $chat->runs_without_terminal) {
            return $this->askToLeave($request, $chat);
        }

        $values = $this->chatAgents->valuesOf($chat->asResource());

        $machine = $request->machine();
        $issued = RequestTerminalChatContinuationCommand::issue($chat->id, $machine, $request->restartCode(), $machineMark, $machineStart);
        $command = $issued->command;

        $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

        return new JsonResponse([
            'code' => $command->data->continueCode,
            'secret' => $issued->secret->getValue(),
            'address' => route('chats.show', $chat->inbox_id),
            'version' => $chat->version,
            'allowed' => $chat->fresh()->is_continue_allowed,
            'values' => [
                ...$values,
                'previousRun' => $chat->sessionRunId(),
            ],
        ]);
    }

    /**
     * Has the program without a window end, and answers that it is still there, with whether a turn runs.
     */
    private function askToLeave(RequestTerminalChatContinuationRequest $request, TerminalChat $chat): JsonResponse
    {
        $command = new AskTerminalRunToLeaveCommand($chat->id, $request->stopsTurn());

        $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

        return new JsonResponse([
            'leaving' => true,
            'working' => $chat->driverRun->turn()->isUnfinished(),
        ], JsonResponse::HTTP_ACCEPTED);
    }
}
