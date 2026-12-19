<?php

declare(strict_types=1);

namespace Domain\Delegation\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionFilter;
use Domain\Profiles\Contracts\ProfilesApi;
use Override;

/**
 * Leaves out how to dispatch a subagent for an agent whose profile does not let it start one.
 */
final readonly class SubagentInstructionFilter implements InstructionFilter
{
    /**
     * The key of the piece that says how to dispatch.
     */
    private const string DISPATCH = 'dispatch';

    public function __construct(private ProfilesApi $profiles) {}

    #[Override]
    public function refusedKeys(Actor $actor): array
    {
        if ($this->profiles->journalDispatchRefusal($actor->actorId())->isDefined()) {
            return [self::DISPATCH];
        }

        return [];
    }
}
