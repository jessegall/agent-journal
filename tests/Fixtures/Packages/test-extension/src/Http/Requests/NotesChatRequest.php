<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the page that shows one chat.
 */
#[Scoped]
final class NotesChatRequest extends TestNoteRequest
{
    /**
     * The id of the chat the address names.
     */
    public function chatId(): string
    {
        return (string) $this->route('chat');
    }
}
