<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Inboxes\Models\InboxMember;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Chat\Dtos\Support\ActorChatSelection;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Illuminate\Support\Collection;

/**
 * @extends AbstractResolver<Collection<int, Chat>>
 */
// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope())]
final class ActorChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        #[Scoped(ChatResolver::CONVERSATIONS, ChatResolver::LABEL_HOLDING, ChatResolver::NEWEST_UP_TO, words: 'search', limit: InboxMember::ATTACHED_LIMIT)]
        private readonly ChatResolver $chats,

    ) {}

    /**
     * The resolver of the selection's chats.
     */
    public static function of(ActorChatSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Chat>
     */
    protected function resolveValue(): Collection
    {
        return $this->chats->resolve();
    }
}
