<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WorkingSubagentReader;
use Override;

/**
 * The subagents of an agent that are at work, in its overview.
 */
final readonly class SubagentOverviewSection implements OverviewSection
{
    public function __construct(private WorkingSubagentReader $subagents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.subagents');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 700;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        return Agent::query()->forActor($actor)->option()
            ->map($this->linesOf(...))
            ->getOrElse([]);
    }

    /**
     * A line for each subagent at work of the agent.
     *
     * @param  Agent  $agent
     * @return list<string>
     */
    private function linesOf(Agent $agent): array
    {
        return $this->subagents->atWorkFor($agent->id)->load('assignment')->map(self::lineOf(...))->values()->all();
    }

    /**
     * The line that shows the subagent.
     */
    private static function lineOf(Agent $subagent): string
    {
        return __('agents.overview.subagent', [
            'name' => $subagent->name,
            'id' => $subagent->id,
            'role' => $subagent->role->getOrElse('-'),
            'inbox' => $subagent->assignment->inbox_id,
        ]);
    }
}
