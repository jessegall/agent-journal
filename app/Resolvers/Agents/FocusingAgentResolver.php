<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Records\Dtos\Support\RecordListSelection;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The agents whose focus is on any of these records, with their focus.
 *
 * @extends AbstractResolver<Collection<int, Agent>>
 */
final class FocusingAgentResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('focus'), Scoped(AgentResolver::FOCUSED_ON_ANY_OF)]
        private readonly AgentResolver $agents,

    ) {}

    /**
     * The resolver of the agents focused on any of these records.
     *
     * @param  list<RecordIdentity>  $records
     */
    public static function onAnyOf(array $records): self
    {
        $selection = new RecordListSelection($records);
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
