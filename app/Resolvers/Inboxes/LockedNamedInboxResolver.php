<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The named inboxes among these ids, oldest first, locked for a change.
 *
 * @extends AbstractResolver<Collection<int, Inbox>>
 */
final class LockedNamedInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Lock, Scoped(InboxResolver::NAMED), Scoped(InboxResolver::OLDEST_FIRST)]
        private readonly InboxResolver $inboxes,

    ) {}

    /**
     * The resolver of the named inboxes among these ids.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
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
