<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\ShortList;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\BusyAgentReader;
use Domain\Core\Agents\Support\StoppedAgentReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Override;

/**
 * The child agents of an agent that are at work, in its overview.
 */
final readonly class StartedAgentSection implements OverviewSection
{
    public function __construct(
        private BusyAgentReader $children,
        private StoppedAgentReader $stopped,
        private WalkedAgentReader $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.started_agents');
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
        return $this->agents->agentOf($actor->actorId())
            ->map($this->linesOf(...))
            ->getOrElse([]);
    }

    /**
     * A line for each child agent at work of the agent.
     *
     * @param  Agent  $agent
     * @return list<string>
     */
    private function linesOf(Agent $agent): array
    {
        $atWork = $this->children->atWorkFor($agent->id);
        $stopped = array_column($this->stopped->among($atWork), 'agentId');
        $children = $atWork->whereNotIn('id', $stopped)->load('assignment')->toBase();

        return ShortList::ofRecords($children, self::lineOf(...), 'agents.overview.started_agents_left_out');
    }

    /**
     * The line that shows the child agent.
     */
    private static function lineOf(Agent $child): string
    {
        return __('agents.overview.started_agent', [
            'name' => $child->name,
            'id' => $child->id,
            'role' => $child->role->getOrElse('-'),
            'inbox' => $child->assignment->inbox_id,
        ]);
    }
}
