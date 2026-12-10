<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Chat\Http\Pages\Chat\ChatActivityPage;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Domain\Chat\Http\Pages\Chat\ChatTerminalPage;
use Domain\Chat\Http\Pages\NewChat\NewChatPage;
use Domain\Chat\Http\Support\ChatHome;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * The chat pages, addressed by inbox: the index opens the newest chat, or New chat when there is none; a chat shows the
 * inbox its address names; New chat is a page of its own.
 *
 * @deprecated
 */
final readonly class ChatController extends JournalController
{
    public function index(ChatHome $home): RedirectResponse
    {
        return $home->redirect();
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
