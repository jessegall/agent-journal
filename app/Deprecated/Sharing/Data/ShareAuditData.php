<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sharing\Data\ShareAuditEntryData;

/**
 * A page of the share's audit, the id the next page starts after, and what pruning kept of the rows it removed.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareAuditData extends Data
{
    /**
     * @param  list<ShareAuditEntryData>  $auditEntries
     */
    public function __construct(
        #[MapName('entries')]
        #[DataCollectionOf(ShareAuditEntryData::class)]
        public readonly array $auditEntries,
        public readonly string|null $nextAfter,
        public readonly int $prunedAllowedReads,
        public readonly int $prunedRefusedReads,
        public readonly int $prunedLifecycleRecords,
        public readonly CarbonImmutable|null $lastPrunedAt = null,
    ) {}
}
