<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A task's place in a phase, as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class PhaseTaskResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $planId
     * @param  string  $phaseId
     * @param  string  $taskId
     * @param  int  $position
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<PhaseResource>  $phase
     * @param  Option<PlanResource>  $root
     * @param  Option<TaskResource>  $task
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $planId,
        #[Ulid]
        public readonly string $phaseId,
        #[Ulid]
        public readonly string $taskId,
        public readonly int $position,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $phase = new None(),
        public readonly Option $root = new None(),
        public readonly Option $task = new None(),
    ) {}
}
