<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Where the chat home takes the viewer: to the newest chat they joined, or the empty chat page when they joined none.
 */
final readonly class ChatHome
{
    public function __construct(private ChatCatalogue $chats, private Redirector $redirect) {}

    public function response(): ChatPage|RedirectResponse
    {
        $newest = $this->chats->joined()->reorder()->newestFirst()->first();

        if ($newest === null) {
            return ChatPage::from();
        }

        return $this->redirect->route('chat.conversation', ['conversation' => $newest->id]);
    }
}
