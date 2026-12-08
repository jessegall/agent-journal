<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Inbox;
use App\Records\Dtos\Support\IdPageSelection;
use App\Support\IdListPage;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The agents that are not retired on this page, oldest first, with one more than its limit.
 *
 * @extends AbstractResolver<Collection<int, Agent>>
 */
final class EligibleAgentPageResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentResolver::UNRETIRED), Scoped(AgentResolver::OLDEST_FIRST), Scoped(AgentResolver::ON_ID_PAGE)]
        private readonly AgentResolver $agents,

    ) {}

    /**
     * The resolver of the agents that are not retired on this page.
     */
    public static function on(IdListPage $page): self
    {
        $selection = new IdPageSelection($page);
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
