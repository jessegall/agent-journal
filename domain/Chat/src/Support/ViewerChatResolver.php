<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Inboxes\Models\InboxMember;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Illuminate\Support\Collection;

/**
 * @extends AbstractResolver<Collection<int, Chat>>
 */
// ----------[ Scopes ]----------

#[Scoped(Chat::class, [
    new PredicateScope('conversations'),
    new AttachedToScope(new Bind('actor', 'authentication')),
    new PredicateScope('oldestUpTo', InboxMember::ATTACHED_LIMIT),
])]
final class ViewerChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Load('activeMembers')]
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
