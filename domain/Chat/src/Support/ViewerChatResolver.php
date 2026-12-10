<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use App\Inboxes\Models\InboxMember;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Support\Collection;

/**
 * @extends AbstractResolver<Collection<int, Chat>>
 *
 * @deprecated
 */
final class ViewerChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('activeMembers')]
        private readonly ChatResolver $chats,

        // ----------[ Dependencies ]----------

        private readonly ResolverContext $context,

    ) {}

    /**
     * The viewer's chats read inside the request's resolver context.
     */
    public static function within(ResolverContext $context): self
    {
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ChatResolver<Collection<int, Chat>> $chats */
        $chats = $readers['chats'];

        return new self($chats, $context);
    }

    /**
     * @return Collection<int, Chat>
     */
    protected function resolveValue(): Collection
    {
        // Who views is read when the chats are, as the resolver may be built before anyone signs in.
        $viewer = ActorReference::of($this->context->authenticatedActor());

        return $this->chats->attachedTo($viewer)->conversations()->oldestUpTo(InboxMember::ATTACHED_LIMIT)->resolve();
    }
}
