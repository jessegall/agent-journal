<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\UpdateChatReaction\UpdateChatReactionCommand;
use Domain\Chat\Http\Requests\ToggleChatReactionRequest;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class ToggleChatReactionController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Gives the message the viewer's reaction or takes it back, and goes back.
     */
    public function __invoke(ToggleChatReactionRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $data = MessageReactionData::from(['reaction' => $request->reaction()]);

        $this->commands->dispatch(
            new UpdateChatReactionCommand($authenticatedActorId, $request->inboxId(), $request->messageId(), $data),
        );

        return $this->redirect->back();
    }
}
