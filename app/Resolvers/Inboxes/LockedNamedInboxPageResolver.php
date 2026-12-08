<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Records\Dtos\Support\IdPageSelection;
use App\Support\IdListPage;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The named inboxes on this page, oldest first, locked for a change, with one more than its limit.
 *
 * @extends AbstractResolver<Collection<int, Inbox>>
 */
final class LockedNamedInboxPageResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Scoped(InboxResolver::NAMED), Scoped(InboxResolver::OLDEST_FIRST), Scoped(InboxResolver::ON_ID_PAGE)]
        private readonly InboxResolver $inboxes,

    ) {}

    /**
     * The resolver of the named inboxes on this page.
     */
    public static function on(IdListPage $page): self
    {
        $selection = new IdPageSelection($page);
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
