<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Domain\Chat\Support\ChatMessageSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Writes a message in a chat as the current actor; an agent in the chat answers on its own.
 */
final readonly class WriteChatMessageController
{
    public function __construct(private ChatMessageSender $sender, private Redirector $redirect) {}

    /**
     * Writes the actor's message in the chat's inbox and goes back.
     */
    public function __invoke(WriteChatMessageRequest $request): RedirectResponse
    {
        $this->sender->send($request);

        return $this->redirect->back();
    }
}
