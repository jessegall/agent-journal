<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Chat\Dtos\Support\ActorChatSelection;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Illuminate\Support\Collection;

/**
 * @extends AbstractResolver<Collection<int, Chat>>
 */
final class ActorChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ChatResolver $chats,

        // ----------[ Dependencies ]----------

        private readonly ActorChatSelection $page,

    ) {}

    /**
     * The resolver of the selection's chats.
     */
    public static function of(ActorChatSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Chat>
     */
    protected function resolveValue(): Collection
    {
        return $this->chats->attachedTo($this->page->actor)->conversations()->labelHolding($this->page->search)->newestUpTo(100)->resolve();
    }
}
