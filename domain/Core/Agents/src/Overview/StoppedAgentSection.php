<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use App\Engine\Overview\ShortList;
use Domain\Core\Agents\Dto\StoppedAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\StoppedAgentReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Override;

/**
 * The child agents of an agent that stopped and wait for it, in its overview.
 */
final readonly class StoppedAgentSection implements OverviewSection
{
    public function __construct(private StoppedAgentReader $stopped, private WalkedAgentReader $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('agents.overview.stopped_agents');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 699;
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
     * A line for each stopped child agent of the agent.
     *
     * @param  Agent  $agent
     * @return list<string>
     */
    private function linesOf(Agent $agent): array
    {
        $children = Agent::query()->startedBy($agent->id)->withWork()->undismissed()->get();
        $stopped = collect($this->stopped->among($children));

        return ShortList::ofRecords($stopped, self::lineOf(...), 'agents.overview.stopped_agents_left_out');
    }

    /**
     * The line that shows the stopped child agent.
     */
    private static function lineOf(StoppedAgent $child): string
    {
        return __('agents.overview.stopped_agent', [
            'name' => $child->name,
            'id' => $child->agentId,
            'role' => $child->role->getOrElse('-'),
            'inbox' => $child->inboxId,
            'reason' => $child->reasonPrompt(),
        ]);
    }
}
