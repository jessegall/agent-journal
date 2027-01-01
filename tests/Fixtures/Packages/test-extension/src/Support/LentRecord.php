<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * A record one agent reads for as long as its work on it takes.
 */
final readonly class LentRecord
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Has the agent read the record.
     */
    public function lend(RecordReference $record, string $agentActorId): void
    {
        $this->agents->shareRecord($record, $agentActorId);
    }

    /**
     * Takes the record back once the work ended.
     */
    public function endShare(RecordReference $record, string $agentActorId): void
    {
        $this->agents->endRecordShare($record, $agentActorId);
    }
}
