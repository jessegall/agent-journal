<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Domain\Chat\Models\Chat;
use Domain\Chat\Support\ViewerChatReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Where the chats index takes the viewer: to the newest chat they joined, or to New chat when they joined none.
 */
final readonly class ChatHome
{
    public function __construct(

        private ViewerChatReader $chats,
        private Redirector $redirect,

    ) {}

    public function redirect(): RedirectResponse
    {
        $newest = $this->chats->newest();

        if ($newest->isEmpty()) {
            return $this->redirect->route('chat.new-chat');
        }

        return $this->redirect->route('chat.show', ['chat' => $newest->get()->id]);
    }
}
