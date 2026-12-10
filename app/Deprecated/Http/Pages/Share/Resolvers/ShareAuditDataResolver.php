<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share\Resolvers;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Pages\Resolvers\ShareDataResolver;
use App\Deprecated\Http\Requests\Sharing\ShareRequest;
use App\Deprecated\Http\Sharing\ShareAuditPage;
use App\Deprecated\Sharing\Data\ShareAuditData;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareAudit;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * A page of the share's audit while the page is at its audit tab; none at another tab.
 *
 * @extends PageDataResolver<ShareAuditData>
 *
 * @implements ScrollPageResolver<ShareAuditData>
 */
#[Scoped]
final class ShareAuditDataResolver extends PageDataResolver implements ScrollPageResolver
{
    private const int ITEMS = 50;

    public function __construct(
        private readonly ShareDataResolver $share,
        private readonly ShareRequest $request,
    ) {}

    protected function resolveValue(): ShareAuditData
    {
        return ShareAuditData::from($this->auditPage($this->share->resolve(), $this->request->auditAfter()));
    }

    public static function itemsField(): string
    {
        return 'entries';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata(
            'auditAfter',
            nextPage: $page->nextAfter,
            currentPage: $this->request->auditAfter() ?? 1,
        );
    }

    private function auditPage(Share $share, string|null $after = null): ShareAuditPage
    {
        $found = $share->auditPage($after, self::ITEMS);
        $items = $found->take(self::ITEMS);

        $auditEntries = [...$items->map(fn (ShareAudit $audit) => $audit->entry)];
        $nextAfter = count($found) > self::ITEMS ? $items->last()?->id : null;

        return ShareAuditPage::of($share, $auditEntries, $nextAfter);
    }
}
