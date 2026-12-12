<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a list page is in its pages, and the addresses of the pages around it.
 */
#[TypeScript]
final class ListPagePagerData extends JournalData
{
    public function __construct(
        public readonly int $page,
        public readonly int $lastPage,
        #[MapOutputName('first_page_url')]
        public readonly string|null $firstPageUrl = null,
        #[MapOutputName('prev_page_url')]
        public readonly string|null $previousPageUrl = null,
        #[MapOutputName('next_page_url')]
        public readonly string|null $nextPageUrl = null,
        #[MapOutputName('last_page_url')]
        public readonly string|null $lastPageUrl = null,
    ) {}

    /**
     * Makes the pager of a list page from its paginator.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return self
     */
    public static function fromPaginator(LengthAwarePaginator $paginator): self
    {
        $lastPage = $paginator->lastPage();
        $firstPageUrl = $paginator->url(1);
        $lastPageUrl = $paginator->url($lastPage);

        return new self(
            $paginator->currentPage(),
            $lastPage,
            $firstPageUrl,
            $paginator->previousPageUrl(),
            $paginator->nextPageUrl(),
            $lastPageUrl,
        );
    }
}
