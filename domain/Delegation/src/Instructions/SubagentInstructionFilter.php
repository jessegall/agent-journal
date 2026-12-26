<?php

declare(strict_types=1);

namespace Domain\Delegation\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionFilter;
use Domain\Delegation\Support\DispatchPermission;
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
    /**
     * The skill on subagents.
     */
    private const string SUBAGENTS = 'subagents';

    public function __construct(private DispatchPermission $permission) {}

    #[Override]
    public function refusedKeys(Actor $actor): array
    {
        if ($this->permission->refusalFor($actor->actorId())->isDefined()) {
            return [self::SUBAGENTS];
        }

        return [];
    }
}
