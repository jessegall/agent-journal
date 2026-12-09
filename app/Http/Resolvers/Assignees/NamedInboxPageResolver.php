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
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Database\Eloquent\Collection;

/**
 * The named inboxes on one page after a cursor, oldest first, locked, with one more to tell whether a page follows.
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

        #[Many, Lock, Scoped(InboxResolver::NAMED_ON_ID_PAGE)]
        private readonly InboxResolver $inboxes,

    ) {}

    /**
     * The resolver of the page after the page's cursor.
     */
    public static function of(IdListPage $page): self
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
