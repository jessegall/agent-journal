<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Enums\SubagentStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of the children one parent delegated to, oldest first, with the badge of the page and the cursor of the next
 * page when there is one.
 */
#[TypeScript]
final class SubagentBranchData extends Data
{
    /**
     * @param  list<SubagentSummaryData>  $children
     */
    public function __construct(
        public readonly string $parentId,
        #[DataCollectionOf(SubagentSummaryData::class)]
        public readonly array $children,
        public readonly SubagentStatus|null $badge,
        public readonly string|null $nextCursor,
    ) {}
}
