<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Http\Requests\ReconnectTerminalChatRequest;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Menus\SettingsMenuReader;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\JsonResponse;

/**
 * Goes on with a chat its owner allowed for this terminal: a new run of the same agent, whose name the chat's folder is
 * kept under.
 */
final readonly class ReconnectTerminalChatController
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private ChatAgentReader $chatAgents,
        private SettingsMenuReader $settings,
    ) {}

    /**
     * Binds the chat to a new run, and answers the run's name; while its owner has not allowed it yet, answers that it
     * waits.
     */
    public function __invoke(ReconnectTerminalChatRequest $request): JsonResponse
    {
        $chat = $request->chat();

        if ($chat->isWaitingWith($request->proof())) {
            return new JsonResponse(['waiting' => true], JsonResponse::HTTP_ACCEPTED);
        }

        $run = $this->reconnect($request, $chat);

        return new JsonResponse([
            'session' => strtolower($run->id),
            'driverLabel' => $this->chatAgents->driverLabelOf($chat->asResource()),
            'deliveryMethod' => $this->settings->deliveryMethodOf($run->id)->get(),
        ]);
    }

    /**
     * Binds the chat to a new run of its agent, as the chat's owner, and gives back the run.
     */
    private function reconnect(ReconnectTerminalChatRequest $request, TerminalChat $chat): DriverRunResource
    {
        $driver = $this->chatAgents->agentOf($chat->asResource())->driver;
        $tokenHash = $request->tokenHash();
        $proof = $request->proof();
        $command = new ReconnectTerminalChatCommand($chat->id, $chat->project_id, $tokenHash, $driver, $proof);

        /**
         * @var DriverRunResource $run
         */
        $run = $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

        return $run;
    }
}
