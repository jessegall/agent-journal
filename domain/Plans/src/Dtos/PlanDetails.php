<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One plan as its read gives it: number, title, type, state, revision and creator, its progress and current phase as
 * every plan list counts them, and its phases with at most 50 task references from the offset, with the offset to
 * read on from when there are more. The brief and notes come only in the context view.
 */
final class PlanDetails extends Dto
{
    /**
     * @param  list<PhaseDetails>  $phases
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly PlanType $type,
        public readonly PlanStatus $status,
        public readonly int $revision,
        public readonly string $creatorType,
        #[Ulid]
        public readonly string $creatorId,
        public readonly PlanProgress $progress,
        public readonly int|null $currentPhase,
        public readonly array $phases,
        public readonly int|null $nextTaskOffset,
        public readonly string|null $brief,
        public readonly string|null $finishNote,
        public readonly string|null $cancelReason,
    ) {}
}
