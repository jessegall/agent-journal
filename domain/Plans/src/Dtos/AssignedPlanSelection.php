<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use App\Support\NumberedPage;
use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Dto;

/**
 * Which of the plans the calling agent holds to list: a title search, the states to keep (none means every state) and
 * the page.
 */
final class AssignedPlanSelection extends Dto
{
    /**
     * @param  list<PlanStatus>  $states
     */
    public function __construct(
        public readonly string|null $search = null,
        public readonly array $states = [],
        public readonly NumberedPage $page = new NumberedPage(),
    ) {}
}
