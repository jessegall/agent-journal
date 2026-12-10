<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Http\Support\ConversationPager;
use Domain\Chat\Http\Support\SelectedChat;
use Domain\Chat\Models\Chat;
use Illuminate\Container\Attributes\Scoped;

/**
 * The viewer's unread messages in the shown chat, read again when a message is read; none while no chat is shown.
 *
 * @extends PageDataResolver<int|null>
 */
#[Scoped]
final class ChatUnreadCountDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SelectedChat $selected,
        private readonly ConversationPager $pages,
    ) {}

    protected function resolveValue(): int|null
    {
        return $this->selected->chat()->map(fn (Chat $chat) => $this->pages->unreadCountOf($chat))->getOrElse(null);
    }
}
