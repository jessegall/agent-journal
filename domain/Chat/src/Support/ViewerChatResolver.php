<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Inboxes\Models\InboxMember;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Illuminate\Support\Collection;

/**
 * @extends AbstractResolver<Collection<int, Chat>>
 */
// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope(new Bind('actor', 'authentication')))]
final class ViewerChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('activeMembers')]
        #[Scoped(ChatResolver::CONVERSATIONS, ChatResolver::OLDEST_UP_TO, limit: InboxMember::ATTACHED_LIMIT)]
        private readonly ChatResolver $chats,

    ) {}

    /**
     * The viewer's chats read inside the request's resolver context.
     */
    public static function within(ResolverContext $context): self
    {
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ChatResolver<Collection<int, Chat>> $chats */
        $chats = $readers['chats'];

        return new self($chats);
    }

    /**
     * @return Collection<int, Chat>
     */
    protected function resolveValue(): Collection
    {
        return $this->chats->resolve();
    }
}
