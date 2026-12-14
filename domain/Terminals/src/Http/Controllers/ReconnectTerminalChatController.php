<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Http\Requests\ReconnectTerminalChatRequest;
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
        private ActorsApi $actors,
        private AgentsApi $agents,
    ) {}

    /**
     * Binds the chat to a new run, and answers the run's name.
     */
    public function __invoke(ReconnectTerminalChatRequest $request): JsonResponse
    {
        $chat = $request->chat();
        $actor = $this->actors->findOrFail($chat->agent_actor_id);
        $driver = $this->agents->forActor($actor)->get()->driver;

        $tokenHash = $request->tokenHash();
        $proof = $request->proof();
        $command = new ReconnectTerminalChatCommand($chat->id, $chat->project_id, $tokenHash, $driver, $proof);

        /**
         * @var DriverRunResource $run
         */
        $run = $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

        return new JsonResponse(['session' => strtolower($run->id)]);
    }
}
