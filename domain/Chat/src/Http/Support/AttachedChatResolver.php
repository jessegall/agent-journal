<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Chat\Dtos\Support\AttachedChatSelection;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;

/**
 * @extends AbstractResolver<Chat>
 *
 * @deprecated
 */
final class AttachedChatResolver extends AbstractResolver
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private readonly ChatResolver $chat,

        // ----------[ Dependencies ]----------

        private readonly AttachedChatSelection $page,

    ) {}

    /**
     * The resolver of the selection's chat; a chat the actor is not attached to is refused as missing.
     */
    public static function of(AttachedChatSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): Chat
    {
        return $this->chat->attachedTo($this->page->actor)->byId($this->page->inboxId)->resolve();
    }
}
