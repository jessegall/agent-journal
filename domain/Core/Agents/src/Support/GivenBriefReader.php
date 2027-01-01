<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\AgentAssignment;

/**
 * Reads the brief a child agent was given about a record.
 */
final readonly class GivenBriefReader
{
    /**
     * The brief with the id; one the agent was not given about that record is not found.
     */
    public function about(
        string $briefId,
        string $childActorId,
        RecordReference $record,
        int $holderRevision,
    ): AgentAssignment {
        $briefs = AgentAssignment::query()->whereKey($briefId)->forChildActor($childActorId)
            ->heldAt($record, $holderRevision);

        foreach ($briefs->option() as $brief) {
            return $brief;
        }

        throw AgentRefused::briefNotFound();
    }
}
