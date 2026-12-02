<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Http\Contracts\HomeDestination;

/**
 * Home opens the chat home: the newest chat, or the start of a new one while there is none.
 */
final readonly class ChatHome implements HomeDestination
{
    public function address(): string
    {
        return route('chat.home', [], false);
    }
}
