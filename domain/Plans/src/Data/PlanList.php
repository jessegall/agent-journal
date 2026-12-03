<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Spatie\LaravelData\Dto;

/**
 * One page of plan cards for the filters, the page it really is after normalizing, its size, and the selected plan.
 */
final class PlanList extends Dto
{
    /**
     * @param  list<PlanCard>  $cards
     */
    public function __construct(
        public readonly array $cards,
        public readonly PlanFilters $filters,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $lastPage,
        public readonly int $total,
        public readonly PlanSelection $selection,
    ) {}
}
