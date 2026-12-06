<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos;

use Domain\Plans\Enums\PlanStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * Which plans to list: a title search, the page, and the plan selected for reading, if any. Web turns its validated
 * input into this; the domain owns what each filter means.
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
        public readonly int|null $selectedPlanNumber = null,
        public readonly int $perPage = self::PAGE_SIZE,
    ) {}
}
