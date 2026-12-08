<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes;

use App\Agents\Models\Agent;
use App\Inboxes\Dtos\Support\ParentInboxSelection;
use App\Inboxes\Models\Inbox;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The inbox a subagent shares with the agent that dispatched it; none for an agent no other agent dispatched.
 *
 * @extends AbstractResolver<Option<Inbox>>
 */
final class ParentInboxResolver extends AbstractResolver
{
    /**
     * @param  InboxResolver<Option<Inbox>>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(InboxResolver::ADDRESSED_TO_IF_GIVEN)]
        private readonly InboxResolver $inbox,

    ) {}

    /**
     * The resolver of the agent's inbox with its parent.
     */
    public static function forAgent(Agent $agent): self
    {
        $selection = new ParentInboxSelection($agent);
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
