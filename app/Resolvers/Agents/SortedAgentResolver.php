<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Inbox;
use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * These agents, oldest first; an id no agent has is left out.
 *
 * @extends AbstractResolver<Collection<int, Agent>>
 */
final class SortedAgentResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(AgentResolver::OLDEST_FIRST)]
        private readonly AgentResolver $agents,

    ) {}

    /**
     * The resolver of these agents, oldest first.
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
     * @return Collection<int, Agent>
     */
    protected function resolveValue(): Collection
    {
        return $this->inboxes->resolve();
    }
}
