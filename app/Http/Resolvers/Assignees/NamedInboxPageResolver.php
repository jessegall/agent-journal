<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Assignees;

use App\Inboxes\Models\Inbox;
use App\Records\Dtos\Support\IdPageSelection;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\IdListPage;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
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
