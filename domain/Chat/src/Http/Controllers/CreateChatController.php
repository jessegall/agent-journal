<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Http\Requests\CreateChatRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts a new chat with a new agent on the viewer's choices, and opens it.
 */
final readonly class CreateChatController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the chat and goes to its page.
     */
    public function __invoke(CreateChatRequest $request): RedirectResponse
    {
        $command = new CreateChatCommand(
            $request->accountId(),
            $request->chat(),
            $request->project(),
            $request->profileId(),
            message: new Some($request->message()),
            imageId: $request->imageId(),
        );

        $conversation = $this->commands->dispatch($command);

        return $this->redirect->route('chats.show', $conversation->inbox->id);
    }
}
