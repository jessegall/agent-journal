<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Http\Sharing\ShareAuditPage;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use Illuminate\Container\Attributes\Scoped;

/**
 * A page of the share's audit while the page is at its audit tab; none at another tab.
 *
 * @extends PageDataResolver<ShareAuditData>
 */
#[Scoped]
final class ShareAuditResolver extends PageDataResolver
{
    private const int ITEMS = 50;

    public function __construct(
        private readonly ShareResolver $share,
        private readonly ShareRequest $request,
    ) {}

    protected function resolveValue(): ShareAuditData
    {
        return ShareAuditData::from($this->auditPage($this->share->resolve(), $this->request->auditAfter()));
    }

    private function auditPage(Share $share, string|null $after): ShareAuditPage
    {
        $found = ShareAudit::findPageOf($share, $after, self::ITEMS);
        $items = array_slice($found, 0, self::ITEMS);

        $auditEntries = array_map(fn (ShareAudit $audit) => $audit->entry, $items);
        $nextAfter = $this->nextAfter($found, $items);

        return ShareAuditPage::of($share, $auditEntries, $nextAfter);
    }

    /**
     * @param  list<ShareAudit>  $found
     * @param  list<ShareAudit>  $items
     */
    private function nextAfter(array $found, array $items): string|null
    {
        if (count($found) <= self::ITEMS) {
            return null;
        }

        return array_last($items)?->id;
    }
}
