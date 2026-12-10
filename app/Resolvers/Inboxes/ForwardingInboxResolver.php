<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Dtos\Support\ActorSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The actor's oldest forwarding inbox; none when the actor is attached to no forwarding inbox.
 *
 * @extends AbstractResolver<Option<Inbox>>
 */
final class ForwardingInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Option<Inbox>>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(InboxResolver::FORWARDING_FOR)]
        private readonly InboxResolver $inbox,

    ) {}

    /**
     * The resolver of the actor's oldest forwarding inbox.
     */
    public static function of(ActorReference $actor): self
    {
        $selection = new ActorSelection($actor);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<Inbox>
     */
    protected function resolveValue(): Option
    {
        return $this->inbox->resolve();
    }
}
