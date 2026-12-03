<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use App\Projects\Dtos\ProjectOwner;
use App\Support\Assign\AssignmentHolder;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * What a plan card shows: the plan, whether it may start now, how far its tasks have got, the phase it is in and the
 * actor that holds it, if any.
 */
final class PlanCard extends Dto
{
    /**
     * @param  Option<AssignmentHolder>  $holder
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $title,
        public readonly PlanType $type,
        public readonly PlanStatus $status,
        public readonly bool $canStart,
        public readonly bool $isFocused,
        public readonly PlanProgress $progress,
        public readonly int|null $currentPhase,
        public readonly Option $holder,
        public readonly ProjectOwner $owner,
    ) {}
}
