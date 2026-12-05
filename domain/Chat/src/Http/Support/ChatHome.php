<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Where the chats index takes the viewer: to the newest chat they joined, or to New chat when they joined none.
 */
final readonly class ChatHome
{
    public function __construct(private ChatCatalogue $chats, private Redirector $redirect) {}

    public function redirect(): RedirectResponse
    {
        $newest = $this->chats->joined()->reorder()->newestFirst()->first();

        if ($newest === null) {
            return $this->redirect->route('chat.new-chat');
        }

        return $this->redirect->route('chat.conversation', ['conversation' => $newest->id]);
    }
}
