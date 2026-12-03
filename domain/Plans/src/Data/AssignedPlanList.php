<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Support\NumberedPaging;
use Spatie\LaravelData\Dto;

/**
 * One page of the plans the calling agent holds, focused first then newest, and how many it holds that match.
 */
final class AssignedPlanList extends Dto
{
    /**
     * @param  list<PlanCard>  $cards
     */
    public function __construct(
        public readonly array $cards,
        public readonly NumberedPaging $page,
        public readonly int $total,
    ) {}
}
