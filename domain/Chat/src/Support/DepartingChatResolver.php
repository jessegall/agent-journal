<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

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
 * Every chat the selection's actor is attached to, editor chats and named ones too: the chats it leaves when it departs.
 *
 * @extends AbstractResolver<Collection<int, Chat>>
 */
// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope())]
final class DepartingChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ChatResolver $chats,

    ) {}

    /**
     * The resolver of the chats the selection's actor leaves.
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
