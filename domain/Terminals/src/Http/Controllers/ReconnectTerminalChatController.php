<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Http\Requests\ReconnectTerminalChatRequest;
use Domain\Terminals\Menus\ChatAgentReader;
use Domain\Terminals\Menus\SettingsMenuReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\AgentLoginReader;
use Domain\Terminals\Support\MachineMark;
use Domain\Terminals\Support\WaiterMachine;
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
        private AgentLoginReader $logins,
        private WaiterMachine $machines,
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

        foreach (MachineMark::in($request) as $mark) {
            $this->machines->keep($run->id, $mark, MachineMark::nameIn($request), MachineMark::startIn($request));
        }

        $reply = [
            'session' => strtolower($run->id),
            'driverLabel' => $this->chatAgents->driverLabelOf($chat->asResource()),
            'deliveryMethod' => $this->settings->deliveryMethodOf($run->id)->get(),
        ];

        foreach ($this->logins->keyOf($run->id) as $loginKey) {
            $reply['loginKey'] = $loginKey;
        }

        return new JsonResponse($reply, headers: ['Cache-Control' => 'no-store']);
    }

    /**
     * Binds the chat to a new run of its agent, as the chat's owner, and gives back the run.
     */
    private function reconnect(ReconnectTerminalChatRequest $request, TerminalChat $chat): DriverRunContract
    {
        $tokenHash = $request->tokenHash();
        $proof = $request->proof();

        $command = new ReconnectTerminalChatCommand(
            $chat->id,
            $chat->project_id,
            $tokenHash,
            $proof,
            MachineMark::in($request),
            $request->project()->linkedFolder(),
        );

        return $this->current->actingAs(
            $request->ownerId(),
            fn (): DriverRunContract => $this->commands->dispatch($command),
        );
    }
}
