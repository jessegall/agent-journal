<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Dtos\Support\AgentSelection;
use App\Agents\Models\AgentSession;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The ids of the agent's running sessions, oldest first, as many as a stack reads.
 *
 * @extends AbstractResolver<list<string>>
 */
final class RunningSessionIdResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::RUNNING_BATCH_FOR)]
        private readonly AgentSessionResolver $sessions,

    ) {}

    /**
     * The resolver of the agent's running session ids.
     */
    public static function ofAgent(string $agentId): self
    {
        $selection = new AgentSelection($agentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        $ids = $this->sessions->resolve()->pluck('id')->all();

        return array_values(array_map(strval(...), $ids));
    }
}
