<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Inboxes\Dtos\InboxMemberGroup;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Chat\Dtos\Support\MemberChatSelection;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use PhpOption\Option;

/**
 * @extends AbstractResolver<Option<Chat>>
 *
 * @deprecated
 */
final class MemberChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ChatResolver $chat,

        // ----------[ Dependencies ]----------

        private readonly MemberChatSelection $page,

    ) {}

    /**
     * The resolver of the chat of these members.
     */
    public static function of(InboxMemberGroup $members): self
    {
        $selection = new MemberChatSelection($members);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Chat>
     */
    protected function resolveValue(): Option
    {
        return $this->chat->addressedTo($this->page->members)->withoutScriptEditor()->resolve();
    }
}
