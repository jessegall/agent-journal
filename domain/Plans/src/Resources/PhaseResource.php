<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use App\Engine\Data\JournalResource;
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
     * @param  list<string>  $taskIds
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $planId,
        public readonly int $position,
        public readonly string $title,
        public readonly string $goal,
        public readonly array $taskIds,
    ) {}
}
