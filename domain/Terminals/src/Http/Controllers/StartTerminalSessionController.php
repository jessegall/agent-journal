<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\Resources\DriverRunResource;
use Domain\Terminals\Commands\StartTerminalSession\StartTerminalSessionCommand;
use Domain\Terminals\Http\Requests\StartTerminalSessionRequest;
use Domain\Terminals\Menus\SettingsMenuReader;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\JsonResponse;

/**
 * Starts a chat in a linked folder: an agent of the project's owner, and the run its hooks and tools call with.
 */
final readonly class StartTerminalSessionController
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private AccountProviderRegistry $providers,
        private SettingsMenuReader $settings,
    ) {}

    /**
     * Creates the chat's agent and its run, and answers the run's name for the chat's own folder.
     */
    public function __invoke(StartTerminalSessionRequest $request): JsonResponse
    {
        $projectId = $request->project()->id;
        $provider = $this->providers->of($request->providerKey());

        $command = new StartTerminalSessionCommand(
            $projectId,
            $request->agent($provider),
            $request->tokenHash(),
            $provider,
            $request->chat(),
            $request->chosenAccountId($provider),
            $request->executionHost(),
            $request->project()->linkedFolder(),
        );

        /**
         * @var DriverRunResource $run
         */
        $run = $this->current->actingAs(
            $request->ownerId(),
            fn (): mixed => $this->commands->dispatch($command),
        );

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $deliveryMethod = $this->settings->deliveryMethodOf($run->id)->get();

        return new JsonResponse([
            'session' => strtolower($run->id),
            'driverLabel' => $provider->label(),
            'deliveryMethod' => $deliveryMethod,
            'chatAddress' => route('chats.show', $chat->inbox_id),
        ]);
    }
}
