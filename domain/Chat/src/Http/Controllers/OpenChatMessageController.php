<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\ChatMessageRequest;
use Inertia\ResponseFactory;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens a link to a message at its scroll anchor in the chat.
 */
final readonly class OpenChatMessageController
{
    public function __construct(private ResponseFactory $inertia) {}

    /**
     * Opens the conversation at the message named by the link.
     */
    public function __invoke(ChatMessageRequest $request): Response
    {
        $href = route('chats.show', $request->recordId());
        $id = rawurlencode((string) $request->route('message'));

        return $this->inertia->location($href.'#message-'.$id);
    }
}
