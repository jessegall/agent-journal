<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Support\ShareAuditPage;

/**
 * A page of the share's audit while the page is at its audit tab; none at another tab.
 *
 * @extends Resolver<ShareAuditData>
 */
final class ShareAuditResolver extends Resolver
{
    private const int ROWS = 50;

    public function __construct(
        private readonly ShareResolver $share,
        private readonly ShareRequest $request,
    ) {}

    public function resolve(): ShareAuditData
    {
        return ShareAuditData::from($this->auditPage($this->share->resolve(), $this->request->auditAfter()));
    }

    private function auditPage(Share $share, string|null $after): ShareAuditPage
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
