<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * One agent and the status its machine can show.
 */
final class MachineAgentRowData extends JournalData
{
    public function __construct(
        public readonly string $runId,
        public readonly string $name,
        public readonly string $status,
        public readonly string $project,
        public readonly string $driver,
    ) {}
}
