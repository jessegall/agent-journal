<?php

declare(strict_types=1);

namespace App\Sharing\Data;

use App\Sharing\Support\ShareAuditPage;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of the share's audit, the id the next page starts after, and what pruning kept of the rows it removed.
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
        public readonly int $prunedLifecycleRows,
        public readonly CarbonImmutable|null $lastPrunedAt,
    ) {}

    public static function fromPage(ShareAuditPage $page): self
    {
        $auditEntries = array_map(ShareAuditEntryData::fromEntry(...), $page->auditEntries);

        return new self(
            $auditEntries,
            $page->nextAfter,
            $page->prunedAllowedReads,
            $page->prunedRefusedReads,
            $page->prunedLifecycleRows,
            $page->lastPrunedAt,
        );
    }
}
