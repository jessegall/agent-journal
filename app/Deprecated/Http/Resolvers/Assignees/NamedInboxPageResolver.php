<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Assignees;

use App\Inboxes\Models\Inbox;
use App\Deprecated\Records\Dtos\Support\IdPageSelection;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The named inboxes on one page after a cursor, oldest first, locked, with one more to show whether a page follows.
 *
 * @extends AbstractResolver<Collection<int, Inbox>>
 */
final class NamedInboxPageResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private readonly InboxResolver $inboxes,

        // ----------[ Dependencies ]----------

        private readonly IdPageSelection $page,

    ) {}

    /**
     * The resolver of the page after the page's cursor.
     */
    public static function of(IdListPage $page): self
    {
        $selection = new IdPageSelection($page);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Inbox>
     */
    protected function resolveValue(): Collection
    {
        return $this->inboxes->namedOnIdPage($this->page->page)->resolve();
    }
}
