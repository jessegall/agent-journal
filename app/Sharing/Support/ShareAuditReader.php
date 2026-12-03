<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;

/**
 * A share's audit for its owner, a page at a time newest first: what happened, when, why and who it shows as having
 * acted, with the totals pruning kept. It holds no content, token or address.
 */
final readonly class ShareAuditReader
{
    private const int ROWS = 50;

    public function page(Share $share, string|null $after): ShareAuditPage
    {
        $found = ShareAudit::findPageOf($share, $after, self::ROWS);
        $rows = array_slice($found, 0, self::ROWS);

        $auditEntries = array_map(fn (ShareAudit $audit) => $audit->entry, $rows);
        $nextAfter = $this->nextAfter($found, $rows);

        return ShareAuditPage::of($share, $auditEntries, $nextAfter);
    }

    /**
     * @param  list<ShareAudit>  $found
     * @param  list<ShareAudit>  $rows
     */
    private function nextAfter(array $found, array $rows): string|null
    {
        if (count($found) <= self::ROWS) {
            return null;
        }

        return array_last($rows)?->id;
    }
}
