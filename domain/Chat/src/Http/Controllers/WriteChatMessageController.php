<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\WriteChatMessageRequest;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Writes a message in a chat as the current actor; an agent in the chat answers on its own.
 */
final readonly class WriteChatMessageController
{
    public function __construct(
        private InboxesApi $inboxes,
        private Redirector $redirect,
    ) {}

    /**
     * Writes the actor's message in the chat's inbox and goes back.
     */
    public function __invoke(WriteChatMessageRequest $request): RedirectResponse
    {
        $data = CreateMessageData::from(['body' => $request->body(), 'files' => $request->files()]);

        foreach ($request->repliesToMessageId() as $repliedMessageId) {
            $this->inboxes->createReply($request->inboxId(), $repliedMessageId, $data);

            return $this->redirect->back();
        }

        $this->inboxes->createMessage($request->inboxId(), $data);

        return $this->redirect->back();
    }
}
