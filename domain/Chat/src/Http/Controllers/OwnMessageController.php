<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Http\Requests\OwnMessageRequest;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Changes and deletes a message its writer sent in a chat.
 */
final readonly class OwnMessageController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Gives the message its new text and goes back.
     */
    public function update(OwnMessageRequest $request): RedirectResponse
    {
        $data = UpdateMessageData::new($request->body());

        $this->commands->dispatch(new UpdateMessageCommand($request->inboxId(), $request->messageId(), $data));

        return $this->redirect->back();
    }

    /**
     * Deletes the message and goes back.
     */
    public function delete(OwnMessageRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new DeleteMessageCommand($request->inboxId(), $request->messageId()));

        return $this->redirect->back();
    }
}
