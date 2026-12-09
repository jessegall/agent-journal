<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Inboxes\Models\Inbox;
use App\Resolvers\Dtos\Support\TimeWindowSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The inboxes that hold a message sent in the window, each with only those messages loaded.
 *
 * @extends AbstractResolver<Collection<int, Inbox>>
 */
final class MessageWindowInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Collection<int, Inbox>>  $inboxes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(InboxResolver::WITH_MESSAGES_SENT_BETWEEN)]
        private readonly InboxResolver $inboxes,

    ) {}

    /**
     * The resolver of the inboxes with messages sent between these moments.
     */
    public static function between(CarbonImmutable $from, CarbonImmutable $until): self
    {
        $selection = new TimeWindowSelection($from, $until);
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
