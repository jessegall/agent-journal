<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Data\CreateChatMessageData;
use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Writes a message in a chat as the current actor; an agent in the chat answers on its own.
 */
final readonly class WriteChatMessageController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Writes the actor's message in the chat's inbox and goes back.
     */
    public function __invoke(WriteChatMessageRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $data = CreateChatMessageData::from(['body' => $request->body(), 'files' => $request->files()]);
        $repliesToMessageId = $request->repliesToMessageId();

        $this->commands->dispatch(
            new CreateChatMessageCommand($authenticatedActorId, $request->inboxId(), $data, $repliesToMessageId),
        );

        return $this->redirect->back();
    }
}
