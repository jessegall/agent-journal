<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use App\Mcp\Support\ToolArgumentSet;
use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Which plans to list: a title search, the page, and the plan selected for reading, if any. Web turns its validated
 * input into this; the domain owns what each filter means.
 *
 * @deprecated
 */
final class PlanListSelection extends Dto
{
    public const int PAGE_SIZE = 20;

    /**
     * @param  list<PlanStatus>  $states  only plans in these states, or every plan when empty
     */
    public function __construct(
        public readonly string|null $search = null,
        public readonly int $page = 1,
        #[Ulid]
        public readonly string|null $selectedPlanId = null,
        public readonly array $states = [],
        public readonly int $perPage = self::PAGE_SIZE,
    ) {}

    public static function filtersOf(ToolArgumentSet $filters): self
    {
        $search = $filters->optionalString('search');
        $page = $filters->positiveInteger('page');
        $states = array_map(PlanStatus::from(...), $filters->list('states'));

        return new self(search: $search, page: $page, states: $states);
    }
}
