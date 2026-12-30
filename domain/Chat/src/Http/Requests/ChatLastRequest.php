<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Middleware\LoadChildPage;
use Illuminate\Container\Attributes\Scoped;

/**
 * A request for the chat the viewer had open last.
 */
#[Scoped]
final class ChatLastRequest extends ChatRequest
{
    /**
     * Whether the viewer is on the page of a chat.
     */
    public function comesFromChat(): bool
    {
        $shownPath = (string) parse_url((string) $this->header(LoadChildPage::SHOWN_PAGE_HEADER), PHP_URL_PATH);

        $chats = route('chats.index', absolute: false);

        return str_starts_with($shownPath, "{$chats}/");
    }
}
