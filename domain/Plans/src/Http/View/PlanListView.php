<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of plans by the list's filters, with how many match and the last page.
 */
#[TypeScript]
final class PlanListView extends Data
{
    /**
     * @param  list<PlanRow>  $rows
     */
    public function __construct(
        #[DataCollectionOf(PlanRow::class)]
        public readonly array $rows,
        public readonly int $total,
        public readonly int $page,
        public readonly int $lastPage,
    ) {}
}
