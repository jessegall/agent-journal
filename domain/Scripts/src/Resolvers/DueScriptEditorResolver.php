<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Domain\Scripts\Dtos\Support\EditorDeadline;
use Illuminate\Support\Collection;

/** @extends AbstractResolver<Collection<int, Agent>> */
// ----------[ Scopes ]----------

#[Scoped(Agent::class, new PredicateScope(
    'dueScriptEditor',
    new Bind('now', 'selection'),
    new Bind('limit', 'selection'),
))]
final class DueScriptEditorResolver extends AbstractResolver
{
    /**
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Load('currentScriptEditorBinding')]
        private readonly AgentResolver $agents,

    ) {}

    public static function byDeadline(CarbonImmutable $now, int $limit): self
    {
        $selection = new EditorDeadline($now, $limit);
        $context = ResolverContext::of(['selection' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var AgentResolver<Collection<int, Agent>> $agents */
        $agents = $readers['agents'];

        return new self($agents);
    }

    protected function resolveValue(): Collection
    {
        return $this->agents->resolve();
    }
}
