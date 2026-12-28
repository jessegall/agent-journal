<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Http\Requests\ChatLastRequest;
use Domain\Chat\Support\BrowserChats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Brings the viewer back to the chat they had open last, of those whose tab is still open. From a chat it leads to the
 * list of all chats, as it does when no tab is open.
 */
final readonly class OpenLastChatController
{
    public function __construct(
        private BrowserChats $browser,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Goes to the chat, or to the list.
     */
    public function __invoke(ChatLastRequest $request): RedirectResponse
    {
        if (! $request->comesFromChat()) {
            foreach ($this->browser->lastOpenedOf($this->current->actor()) as $chat) {
                return $this->redirect->route('chats.show', $chat->id);
            }
        }

        return $this->redirect->route('chats.index');
    }
}
