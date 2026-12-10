<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Dtos\Support\ActorSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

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
