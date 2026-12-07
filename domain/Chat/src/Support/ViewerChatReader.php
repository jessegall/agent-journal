<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Inboxes\Models\InboxMember;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Illuminate\Support\Collection;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Chat::class, [
    new PredicateScope('conversations'),
    new AttachedToScope(new Bind('actor', 'authentication')),
    new PredicateScope('oldestUpTo', InboxMember::ATTACHED_LIMIT),
])]

/**
 * The conversations the signed-in viewer is in: all of them oldest first, those of two, and the newest.
 */
final readonly class ViewerChatReader
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $joined
     * @param  ChatResolver<Collection<int, Chat>>  $pairs
     * @param  ChatResolver<Collection<int, Chat>>  $newest
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private ChatResolver $joined,

        #[Resolve(Resolve::COLLECTION)]
        #[Scoped([
            new PredicateScope('conversations'),
            new AttachedToScope(new Bind('actor', 'authentication')),
            new PredicateScope('withMemberCount', 2),
            new PredicateScope('oldestUpTo', InboxMember::ATTACHED_LIMIT),
        ])]
        private ChatResolver $pairs,

        #[Resolve(Resolve::COLLECTION)]
        #[Scoped([
            new PredicateScope('conversations'),
            new AttachedToScope(new Bind('actor', 'authentication')),
            new PredicateScope('newestUpTo', 1),
        ])]
        private ChatResolver $newest,

    ) {}

    /**
     * The viewer's chats read inside the request's resolver context.
     */
    public static function within(ResolverContext $context): self
    {
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ChatResolver<Collection<int, Chat>> $joined */
        $joined = $readers['joined'];

        /** @var ChatResolver<Collection<int, Chat>> $pairs */
        $pairs = $readers['pairs'];

        /** @var ChatResolver<Collection<int, Chat>> $newest */
        $newest = $readers['newest'];

        return new self($joined, $pairs, $newest);
    }

    /**
     * @return Collection<int, Chat>
     */
    public function joined(): Collection
    {
        return $this->joined->resolve();
    }

    /**
     * @return Collection<int, Chat>
     */
    public function pairs(): Collection
    {
        return $this->pairs->resolve();
    }

    /**
     * @return Option<Chat>
     */
    public function newest(): Option
    {
        $newest = $this->newest->resolve()->first();

        return Option::fromValue($newest);
    }
}
