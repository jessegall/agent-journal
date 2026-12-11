<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\ChatStore;
use Domain\Chat\Http\Requests\CreateChatRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Creates a chat between the viewer and an agent and opens it.
 */
final readonly class CreateChatController
{
    public function __construct(
        private ChatStore $chats,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the chat and goes to its page.
     */
    public function __invoke(CreateChatRequest $request): RedirectResponse
    {
        $label = $request->label();
        $chatId = $this->chats->createChat($this->current->actor(), $label, $request->agentId());

        return $this->redirect->route('chats.show', $chatId);
    }
}
