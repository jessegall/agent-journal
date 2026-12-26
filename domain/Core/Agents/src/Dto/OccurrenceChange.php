<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use Domain\Core\Agents\Enums\NativeStatus;

/**
 * What one report of a driver says about one native child: which run of it, in what order, and where it stands.
 */
final class OccurrenceChange extends JournalDto
{
    public function __construct(
        public readonly string $occurrence,
        public readonly int $sequence,
        public readonly NativeStatus $status,
        public readonly string $sessionDigest,
    ) {}

    /**
     * The change a start or a stop report makes.
     */
    public static function of(NativeSubagentData $report): self
    {
        $status = $report->isStarted ? NativeStatus::Running : NativeStatus::Finished;

        return new self($report->occurrence, $report->sequence, $status, $report->sessionDigest);
    }
}
