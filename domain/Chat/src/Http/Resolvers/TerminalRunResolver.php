<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Agents\Dtos\Support\AgentSelection;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The agent's newest runs with all their segments, as many as its terminal lists.
 *
 * @extends AbstractResolver<Collection<int, ProcessRun>>
 */
final class TerminalRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private readonly ProcessRunResolver $runs,

        // ----------[ Dependencies ]----------

        private readonly AgentSelection $page,

    ) {}

    /**
     * The resolver of the runs the agent's terminal lists.
     */
    public static function ofAgent(string $agentId): self
    {
        $selection = new AgentSelection($agentId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, ProcessRun>
     */
    protected function resolveValue(): Collection
    {
        return $this->runs->terminalOf($this->page->agentId)->resolve();
    }
}
