<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use App\Mcp\Support\ToolArgumentSet;
use App\Support\NumberedPage;
use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Dto;

/**
 * Which of the plans the calling agent holds to list: a title search, the states to keep (none means every state) and
 * the page.
 *
 * @deprecated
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

    public static function filtersOf(ToolArgumentSet $filters): self
    {
        $search = $filters->optionalString('search');
        $states = array_map(PlanStatus::from(...), $filters->list('states'));
        $page = new NumberedPage($filters->positiveInteger('page'), $filters->positiveInteger('per_page'));

        return new self(search: $search, states: $states, page: $page);
    }
}
