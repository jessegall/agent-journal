<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Inboxes;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Resolvers\Dtos\Support\ActorSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use PhpOption\Option;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;

/**
 * The actor's oldest forwarding inbox; none when the actor is attached to no forwarding inbox.
 *
 * @extends AbstractResolver<Option<Inbox>>
 *
 * @deprecated
 */
final class ForwardingInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Option<Inbox>>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private readonly ActorSelection $page,

    ) {}

    /**
     * The resolver of the actor's oldest forwarding inbox.
     */
    public static function of(ActorReference $actor): self
    {
        $selection = new ActorSelection($actor);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Inbox>
     */
    protected function resolveValue(): Option
    {
        return $this->inbox->forwardingFor($this->page->actor)->resolve();
    }
}
