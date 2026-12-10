<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Data\ChatMembersData;
use Domain\Chat\Http\Support\ConversationPager;
use Domain\Chat\Http\Support\SelectedChat;
use Domain\Chat\Models\Chat;
use Illuminate\Container\Attributes\Scoped;

/**
 * The shown chat's members and the capabilities the viewer holds over them, read again when the membership changes;
 * none while no chat is shown.
 *
 * @extends PageDataResolver<ChatMembersData|null>
 */
#[Scoped]
final class ChatMembersDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SelectedChat $selected,
        private readonly ConversationPager $pages,
    ) {}

    protected function resolveValue(): ChatMembersData|null
    {
        return $this->selected->chat()->map(fn (Chat $chat) => $this->pages->membersOf($chat))->getOrElse(null);
    }
}
