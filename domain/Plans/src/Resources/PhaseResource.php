<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * A phase as it is sent out, with the ids of its tasks in order.
 */
final class PhaseResource extends Resource
{
    /**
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
