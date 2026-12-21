<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The lists the chats of a viewer stand in: its favorites, and the others.
 */
enum ChatSection: string
{
    use ComparesSelf;

    case Favorites = 'favorites';
    case Others = 'others';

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
