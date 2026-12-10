<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Resolvers;

use App\Agents\Dtos\Support\AgentSelection;
use App\Agents\Models\AgentSession;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The agent's sessions, newest first, as many as its history shows.
 *
 * @extends AbstractResolver<list<AgentSession>>
 */
final class SessionHistoryResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private readonly AgentSelection $page,

    ) {}

    /**
     * The resolver of the agent's session history.
     */
    public static function ofAgent(string $agentId): self
    {
        $selection = new AgentSelection($agentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return list<AgentSession>
     */
    protected function resolveValue(): array
    {
        return array_values($this->sessions->historyOf($this->page->agentId)->resolve()->all());
    }
}
