<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use App\Records\Concerns\IncludesWorkCard;
use App\Records\WorkCard;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Dto;

/**
 * What a plan card shows: the plan, whether it may start now, how far its tasks have got, the phase it is in and the
 * actor that holds it, if any.
 *
 * @deprecated
 */
final class PlanCard extends Dto
{
    use IncludesWorkCard;

    public function __construct(
        #[Hidden]
        public readonly WorkCard $work,
        public readonly PlanType $type,
        public readonly PlanStatus $status,
        public readonly bool $canStart,
        public readonly bool $isFocused,
        public readonly PlanProgress $progress,
        public readonly int|null $currentPhase = null,
    ) {}
}
