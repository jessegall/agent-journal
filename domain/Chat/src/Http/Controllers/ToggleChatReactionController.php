<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use Domain\Chat\ChatStore;
use Domain\Chat\Http\Requests\ToggleChatReactionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class ToggleChatReactionController
{
    public function __construct(
        private ChatStore $chats,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Gives the message the viewer's reaction or takes it back, and goes back.
     */
    public function __invoke(ToggleChatReactionRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();
        $this->chats->toggleReaction($actor, $request->inboxId(), $request->messageId(), $request->reaction());

        return $this->redirect->back();
    }
}
