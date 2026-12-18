<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;

/**
 * How an agent is deleted: forced, it is deleted while a run keeps it busy, and that run ends.
 */
final class DeleteAgentData extends JournalData
{
    public function __construct(
        public readonly bool $isForced = false,
    ) {}
}
