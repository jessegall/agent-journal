<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Deprecated\Resolvers\Dtos\Support\TimeWindowSelection;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;

/**
 * The inboxes that hold a message sent in the window, each with only those messages loaded.
 *
 * @extends AbstractResolver<Collection<int, Inbox>>
 *
 * @deprecated
 */
final class MessageWindowInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly InboxResolver $inboxes,

        // ----------[ Dependencies ]----------

        private readonly TimeWindowSelection $page,

    ) {}

    /**
     * The resolver of the inboxes with messages sent between these moments.
     */
    public static function between(CarbonImmutable $from, CarbonImmutable $until): self
    {
        $selection = new TimeWindowSelection($from, $until);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, Inbox>
     */
    protected function resolveValue(): Collection
    {
        return $this->inboxes->withMessagesSentBetween($this->page->from, $this->page->until)->resolve();
    }
}
