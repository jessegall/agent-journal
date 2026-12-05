<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Pages\Chat\ChatActivityPage;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Http\Pages\Chat\ChatTerminalPage;
use Domain\Chat\Http\Pages\NewChat\NewChatPage;
use Domain\Chat\Support\ChatDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * The chat pages, addressed by inbox: the chat home opens the newest chat, or with none the start of a new one; a chat
 * shows the inbox its address names; New chat is a page of its own.
 */
final readonly class ChatController
{
    public const string PAGE = ChatPage::COMPONENT;

    public const string NEW_CHAT_PAGE = NewChatPage::COMPONENT;

    public function home(ChatDirectory $chats, Redirector $redirect): ChatPage|RedirectResponse
    {
        $newest = $chats->joined()->reorder()->newestFirst()->first();

        if ($newest !== null) {
            return $redirect->route('chat.conversation', ['conversation' => $newest->id]);
        }

        return ChatPage::from();
    }

    public function newChat(): NewChatPage
    {
        return NewChatPage::from();
    }

    public function conversation(): ChatPage
    {
        return ChatPage::from();
    }

    public function terminal(): ChatTerminalPage
    {
        return ChatTerminalPage::from();
    }

    public function activity(): ChatActivityPage
    {
        return ChatActivityPage::from();
    }
}
