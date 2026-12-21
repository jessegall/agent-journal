<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * The lists the chats of a viewer stand in: its favorites, and the others.
 */
enum ChatSection: string
{
    use ComparesSelf;

    case Favorites = 'favorites';
    case Others = 'others';

    /**
     * The list the chat stands in.
     */
    public static function of(InboxContract $chat): self
    {
        if ($chat->isFavorite()) {
            return self::Favorites;
        }

        return self::Others;
    }

    /**
     * The name of the list.
     */
    public function label(): string
    {
        return match ($this) {
            self::Favorites => __('chat.chat_section.favorites'),
            self::Others => __('chat.chat_section.others'),
        };
    }
}
