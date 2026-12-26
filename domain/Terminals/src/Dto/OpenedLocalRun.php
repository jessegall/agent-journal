<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Models\DriverRun;

/**
 * The run of a child agent that is about to start on the user's machine, with the key its hooks and tools report with.
 */
final class OpenedLocalRun extends JournalDto
{
    public function __construct(public readonly DriverRun $run, public readonly string $token) {}
}
