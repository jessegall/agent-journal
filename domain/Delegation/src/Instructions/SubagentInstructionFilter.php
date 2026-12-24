<?php

declare(strict_types=1);

namespace Domain\Delegation\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionFilter;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Contracts\ProfilesApi;
use Override;

/**
 * Leaves out how to dispatch a subagent for an agent whose profile does not let it start one, and how to choose its model
 * for an agent that is a subagent itself.
 */
final readonly class SubagentInstructionFilter implements InstructionFilter
{
    /**
     * The key of the piece that says how to dispatch.
     */
    private const string DISPATCH = 'dispatch';

    /**
     * The key of the piece that says how to choose the model of a subagent.
     */
    private const string CHOOSING_A_MODEL = 'choosing-a-model';

    public function __construct(private ProfilesApi $profiles, private AgentsApi $agents) {}

    #[Override]
    public function refusedKeys(Actor $actor): array
    {
        if ($this->profiles->journalDispatchRefusal($actor->actorId())->isDefined()) {
            return [self::DISPATCH, self::CHOOSING_A_MODEL];
        }

        $isSubagent = $this->agents->findFirst(AgentFilters::parentOf($actor->actorId()))->isDefined();

        if ($isSubagent) {
            return [self::CHOOSING_A_MODEL];
        }

        return [];
    }
}
