<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentSession;
use App\Records\Dtos\Support\LimitSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The running sessions whose last turn failed, most recently failed first, at most the limit, with their agents.
 *
 * @extends AbstractResolver<Collection<int, AgentSession>>
 */
final class FailedSessionResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('agent'), Scoped(AgentSessionResolver::FAILED_RECENT_FIRST)]
        private readonly AgentSessionResolver $sessions,

    ) {}

    /**
     * The resolver of at most this many failed sessions.
     */
    public static function atMost(int $limit): self
    {
        $selection = new LimitSelection($limit);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, AgentSession>
     */
    protected function resolveValue(): Collection
    {
        return $this->sessions->resolve();
    }
}
