<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;

/**
 * A phase of a plan as its overview gives it.
 */
final class PhaseOverviewData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $goal
     * @param  string  $progress
     * @param  string|Optional  $ended  how many of its tasks ended, in words; left out when none did
     * @param  list<PlanTaskLineData>  $tasks
     */
    public function __construct(
        public readonly string $title,
        public readonly string $goal,
        public readonly string $progress,
        public readonly string|Optional $ended,
        #[DataCollectionOf(PlanTaskLineData::class)]
        public readonly array $tasks,
    ) {}
}
