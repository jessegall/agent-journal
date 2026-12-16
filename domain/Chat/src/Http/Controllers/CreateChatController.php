<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Http\Requests\CreateChatRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use PhpOption\None;

/**
 * Starts a new chat with a new agent on the viewer's choices, and opens it.
 */
final readonly class CreateChatController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the chat and goes to its page.
     */
    public function __invoke(CreateChatRequest $request): RedirectResponse
    {
        $actor = $this->current->actor();

        $command = new CreateChatCommand(
            $request->accountId(),
            $request->chat(),
            $request->projectId(),
            $request->profileId(),
            None::create(),
            None::create(),
            None::create(),
        );

        $chat = $this->commands->dispatch($command);

        return $this->redirect->route('chats.show', $chat->id);
    }
}
