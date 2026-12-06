<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Http\Requests\Sharing\ShareRequest;
use App\Http\Sharing\ShareAuditPage;
use App\Resolvers\Sharing\ShareAuditResolver as ShareAuditSubject;
use App\Sharing\Data\ShareAuditData;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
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
final class ShareAuditResolver extends PageDataResolver implements ScrollPageResolver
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

    public function itemsField(): string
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

    private function auditPage(Share $share, string|null $after): ShareAuditPage
    {
        $found = array_values(ShareAuditSubject::pageFor($share, $after, self::ITEMS)->many()->resolve()->all());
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
