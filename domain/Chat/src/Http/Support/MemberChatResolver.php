<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Inboxes\Dtos\InboxMemberGroup;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Dtos\Support\MemberChatSelection;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use PhpOption\Option;

/**
 * @extends AbstractResolver<Option<Chat>>
 */
// ----------[ Scopes ]----------

#[Scoped(Chat::class, [
    new PredicateScope('addressedTo', new Bind('members')),
    new PredicateScope('withoutScriptEditor'),
])]
final class MemberChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ChatResolver $chat,

    ) {}

    /**
     * The resolver of the chat of these members.
     */
    public static function of(InboxMemberGroup $members): self
    {
        $selection = new MemberChatSelection($members);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Chat>
     */
    protected function resolveValue(): Option
    {
        return $this->chat->resolve();
    }
}
