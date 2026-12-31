<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Chat\Contracts\ChatApi;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Http\Requests\StartTerminalSessionRequest;
use Domain\Terminals\Menus\SettingsMenuReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\AgentLoginReader;
use Domain\Terminals\Support\MachineMark;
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
        private ChatApi $chats,
        private AgentLoginReader $logins,
    ) {}

    /**
     * Creates the chat's agent and its run, and answers the run's name for the chat's own folder.
     */
    public function __invoke(StartTerminalSessionRequest $request): JsonResponse
    {
        $projectId = $request->project()->id;
        $provider = $this->providers->of($request->providerKey());

        $command = new RegisterTerminalSessionCommand(
            $projectId,
            $request->agent(),
            $request->tokenHash(),
            $provider,
            $request->chat(),
            $request->chosenAccountId($provider),
            $request->executionHost(),
            $request->project()->linkedFolder(),
            MachineMark::in($request),
            MachineMark::nameIn($request),
        );

        $run = $this->current->actingAs(
            $request->ownerId(),
            fn (): DriverRunContract => $this->commands->dispatch($command),
        );

        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $deliveryMethod = $this->settings->deliveryMethodOf($run->id)->get();

        $reply = [
            'session' => strtolower($run->id),
            'driverLabel' => $provider->label(),
            'deliveryMethod' => $deliveryMethod,
            'chatAddress' => route('chats.show', $chat->inbox_id),
        ];

        foreach ($this->logins->keyOf($run->id) as $loginKey) {
            $reply['loginKey'] = $loginKey;
        }

        if ($this->chats->openInWaitingPage($request->ownerId(), $projectId, $chat->inbox_id)) {
            $reply['waitingPage'] = 'yes';
        }

        $extraFiles = $request->project()->alsoSend;

        if ($chat->hasOwnCopy() && $extraFiles !== []) {
            $reply['extraFiles'] = implode("\n", $extraFiles);
        }

        return new JsonResponse($reply, headers: ['Cache-Control' => 'no-store']);
    }
}
