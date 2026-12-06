<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use Domain\Plans\Dtos\PlanListSelection;
use Domain\Plans\Enums\PlanStateGroup;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The accepted filters of the plans page as the browser keeps them in the query string: search words, page and the
 * selected plan's number.
 */
#[TypeScript]
final class PlanFiltersData extends Data
{
    public function __construct(
        #[MapName('q'), Max(200)]
        public readonly string|null $search = null,
        #[Min(1)]
        public readonly int $page = 1,
        #[Regex('/^[1-9][0-9]{0,18}$/')]
        public readonly string|Optional $plan = new Optional(),
        public readonly PlanStateGroup|Optional $state = new Optional(),
    ) {}

    /**
     * The same filters on the page the domain settled on, which may differ from the one asked for.
     */
    public function onPage(int $page): self
    {
        return self::from([...$this->toArray(), 'page' => $page]);
    }

    /**
     * The filters as the plans page's query string: no empty search, no first page.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return array_filter($this->toArray(), fn (mixed $filterValue) => $filterValue !== null && $filterValue !== 1);
    }

    public function toDomain(): PlanListSelection
    {
        return new PlanListSelection(
            search: $this->search,
            page: $this->page,
            states: $this->state instanceof Optional ? [] : $this->state->states(),
            selectedPlanNumber: $this->plan instanceof Optional ? null : (int) $this->plan,
        );
    }
}
