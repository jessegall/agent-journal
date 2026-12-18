<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A phase as it is sent out, with the ids of its tasks in order.
 */
final class PhaseResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $planId
     * @param  int  $position
     * @param  string  $title
     * @param  string  $goal
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, PhaseTaskResource>  $phaseTasks
     * @param  Collection<int, PhaseTaskResource>  $phaseTasksFromLast
     * @param  Collection<int, PhaseTaskResource>  $phaseTasksInOrder
     * @param  Option<PlanResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $planId,
        public readonly int $position,
        public readonly string $title,
        public readonly string $goal,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[DataCollectionOf(PhaseTaskResource::class)]
        public readonly Collection $phaseTasks = new Collection(),
        #[DataCollectionOf(PhaseTaskResource::class)]
        public readonly Collection $phaseTasksFromLast = new Collection(),
        #[DataCollectionOf(PhaseTaskResource::class)]
        public readonly Collection $phaseTasksInOrder = new Collection(),
        public readonly Option $root = new None(),
    ) {}
}
