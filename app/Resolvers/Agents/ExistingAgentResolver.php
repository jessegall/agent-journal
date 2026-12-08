<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The agents of these ids that exist; an id with no agent is left out.
 *
 * @extends AbstractResolver<Collection<int, Agent>>
 */
#[Scoped]
final class ExistingAgentResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids')]
        private readonly AgentResolver $agents,

    ) {}

    /**
     * The resolver of the agents of these ids.
     *
     * @param  list<string>  $ids
     */
    public static function of(array $ids): self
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
        return $this->agents->resolve();
    }
}
