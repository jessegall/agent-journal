<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Actors\ActorReference;
use App\Actors\Dtos\Support\ActorSelection;
use App\Inboxes\Models\Inbox;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The inboxes the actor is attached to, with their active members.
 *
 * @extends AbstractResolver<Collection<int, Inbox>>
 */
final class ActorInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('activeMembers'), Scoped(InboxResolver::ATTACHED_TO, 'actor')]
        private readonly InboxResolver $inboxes,

    ) {}

    /**
     * The resolver of the inboxes the actor is attached to.
     */
    public static function of(ActorReference $actor): self
    {
        $selection = new ActorSelection($actor);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, Inbox>
     */
    protected function resolveValue(): Collection
    {
        return $this->inboxes->resolve();
    }
}
