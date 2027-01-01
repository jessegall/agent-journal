<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Records\RecordReference;

/**
 * A kind of goal the journal wakes its agent for once when it is left open, and then takes back.
 */
interface SettledGoalSource
{
    /**
     * Wakes the agent once for the work it left open, or takes back what it was woken for; says whether it had any it
     * can go on with.
     */
    public function settle(string $actorId): bool;

    /**
     * Takes back the work of the record from the agent that began no turn for it, while its holder is as it was; nothing
     * for a record of another kind.
     */
    public function takeBackUnbegun(RecordReference $record, string $actorId, int $holderRevision): void;
}
