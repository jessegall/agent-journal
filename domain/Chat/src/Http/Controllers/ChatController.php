<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Http\Controllers\JournalController;
use Domain\Chat\Http\Pages\Chat\ChatActivityPage;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Http\Pages\Chat\ChatTerminalPage;
use Domain\Chat\Http\Pages\NewChat\NewChatPage;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\Response;

/**
 * The chat pages, addressed by inbox: the index opens the newest chat, or New chat when there is none; a chat shows the
 * inbox its address names; New chat is a page of its own.
 */
final readonly class ChatController extends JournalController
{
    public function index(ChatCatalogue $chats, Redirector $redirect): RedirectResponse
    {
        $newest = $chats->joined()->reorder()->newestFirst()->first();

        if ($newest === null) {
            return $redirect->route('chat.new-chat');
        }

        return $redirect->route('chat.show', ['chat' => $newest->id]);
    }

    public function new(): Response
    {
        return $this->renderPage(NewChatPage::class);
    }

    public function chat(): Response
    {
        return $this->renderPage(ChatPage::class);
    }

    public function terminal(): Response
    {
        return $this->renderPage(ChatTerminalPage::class);
    }

    public function activity(): Response
    {
        return $this->renderPage(ChatActivityPage::class);
    }
}
