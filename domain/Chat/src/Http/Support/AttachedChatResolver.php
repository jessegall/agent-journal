<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;

/**
 * @extends AbstractResolver<Chat>
 */
// ----------[ Scopes ]----------

#[Scoped(Chat::class, new AttachedToScope())]
final class AttachedChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new IdScope('inboxId'))]
        private readonly ChatResolver $chat,

    ) {}

    /**
     * The resolver of the selection's chat; a chat the actor is not attached to is refused as missing.
     */
    public static function of(AttachedChatSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): Chat
    {
        return $this->chat->resolve();
    }
}
