<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Domain\Chat\Contracts\ChatConversations;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the page that shows one chat.
 */
#[Scoped]
final class NotesChatRequest extends TestNoteRequest
{
    /**
     * Finds the chat while the request is checked, so a chat the viewer may not see is not found, and building the
     * page asks the database nothing.
     */
    public function authorize(ChatConversations $conversations): bool
    {
        $conversations->of($this->chatId());

        return true;
    }

    /**
     * The id of the chat the address names.
     */
    public function chatId(): string
    {
        return (string) $this->route('chat');
    }
}
