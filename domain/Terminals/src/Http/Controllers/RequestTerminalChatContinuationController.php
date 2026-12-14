<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Http\Requests\RequestTerminalChatContinuationRequest;
use Domain\Terminals\Menus\TerminalChatsMenuReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Requests to go on with an offline chat of the folder from a terminal: answers the code the terminal shows, the secret it
 * goes on with once allowed, and the page where the owner allows it.
 */
final readonly class RequestTerminalChatContinuationController
{
    public function __construct(
        private CurrentActor $current,
        private CommandBus $commands,
        private TerminalChatsMenuReader $chatsAddress,
    ) {}

    /**
     * Lets the chat wait for its owner, and answers what the terminal needs to go on once allowed.
     */
    public function __invoke(RequestTerminalChatContinuationRequest $request): JsonResponse
    {
        $chat = $request->chat();
        $code = Str::upper(Str::random(6));
        $secret = bin2hex(random_bytes(32));

        $data = RequestTerminalChatContinuationData::from([
            'continueCode' => $code,
            'continueSecretDigest' => hash('sha256', $secret),
            'continueMachine' => $request->machine(),
        ]);

        $command = new RequestTerminalChatContinuationCommand($chat->id, $data);

        $this->current->actingAs($request->ownerId(), fn (): mixed => $this->commands->dispatch($command));

        return new JsonResponse([
            'code' => $code,
            'secret' => $secret,
            'address' => route('projects.show', $chat->project_id),
            'version' => $chat->version,
            'values' => $this->chatsAddress->valuesOf($chat),
        ]);
    }
}
