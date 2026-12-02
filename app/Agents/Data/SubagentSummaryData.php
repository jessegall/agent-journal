<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Enums\SubagentStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One child in a parent's branch: its latest job, where that job stands, and how many jobs its own children hold,
 * with how many of those still work, for a folded branch.
 */
#[TypeScript]
final class SubagentSummaryData extends Data
{
    public function __construct(
        public readonly string $jobId,
        public readonly string $childId,
        public readonly string $childName,
        public readonly SubagentStatus $status,
        public readonly int $descendantCount,
        public readonly int $workingDescendantCount,
        public readonly CarbonImmutable $startedAt,
    ) {}
}
