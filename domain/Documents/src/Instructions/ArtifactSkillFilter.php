<?php

declare(strict_types=1);

namespace Domain\Documents\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Contracts\WithoutArtifacts;
use App\Engine\Instructions\Contracts\InstructionFilter;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * Keeps the skill on handing over a web page to the agents that cannot publish one themselves.
 */
final readonly class ArtifactSkillFilter implements InstructionFilter
{
    /**
     * The skill on handing over a web page.
     */
    private const string SKILL = 'artifacts';

    public function __construct(private AgentsApi $agents, private DriverRegistry $drivers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusedKeys(Actor $actor): array
    {
        $needsSkill = $this->agents->findFirst(AgentFilters::forActors([$actor->actorId()]))
            ->filter($this->runsWithoutArtifacts(...))
            ->isDefined();

        if ($needsSkill) {
            return [];
        }

        return [self::SKILL];
    }

    /**
     * Whether the driver of the agent cannot publish a page its provider publishes elsewhere.
     */
    private function runsWithoutArtifacts(AgentContract $agent): bool
    {
        return $this->drivers->driverFor($agent->driver) instanceof WithoutArtifacts;
    }
}
