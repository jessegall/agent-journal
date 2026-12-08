<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Actors\ActorReference;
use App\Actors\Dtos\Support\ActorRecordSelection;
use App\Inboxes\Models\Inbox;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The ids of the inboxes among these that the actor is attached to.
 *
 * @extends AbstractResolver<list<string>>
 */
final class AttachedInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(InboxResolver::ATTACHED_TO, 'actor')]
        private readonly InboxResolver $inboxes,

    ) {}

    /**
     * The resolver of the inboxes among these that the actor is attached to.
     *
     * @param  list<string>  $ids
     */
    public static function among(ActorReference $actor, array $ids): self
    {
        $selection = new ActorRecordSelection($actor, $ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        $ids = $this->inboxes->resolve()->pluck('id')->all();

        return array_values(array_map(strval(...), $ids));
    }
}
