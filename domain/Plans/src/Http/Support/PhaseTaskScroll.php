<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Support;

use App\Http\Contracts\ScrollPageResolver;
use Domain\Plans\Data\PhaseTaskPageData;
use Inertia\ScrollMetadata;

/**
 * @implements ScrollPageResolver<PhaseTaskPageData>
 *
 * @deprecated
 */
final readonly class PhaseTaskScroll implements ScrollPageResolver
{
    public function __construct(private PhaseTaskPageData $page) {}

    public function resolve(): PhaseTaskPageData
    {
        return $this->page;
    }

    public static function itemsField(): string
    {
        return 'records';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $cursor = OutlinePageRequest::phaseCursor((int) $page->phase);
        $nextPage = is_string($page->nextAfter) ? $page->nextAfter : null;

        return new ScrollMetadata($cursor, nextPage: $nextPage, currentPage: $page->after);
    }
}
