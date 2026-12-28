<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * The program of another agent, which started this one itself and reported it.
 */
final class ObservedInRun extends JournalDto implements AgentPlace
{
    public function __construct(
        public readonly string $hostId,
        public readonly DriverRun $run,
        public readonly OccurrenceChange $change,
    ) {}
}
