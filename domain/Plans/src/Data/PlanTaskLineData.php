<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;

/**
 * A task of a plan as its overview names it.
 */
final class PlanTaskLineData extends JournalData
{
    public function __construct(
        public readonly string $task,
        public readonly int $number,
        public readonly string $title,
        public readonly string $status,
    ) {}
}
