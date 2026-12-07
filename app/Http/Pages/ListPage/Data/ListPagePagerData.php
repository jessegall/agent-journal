<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Data;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a paged list stands and the addresses its paginator gives it.
 */
#[TypeScript]
final class ListPagePagerData extends Data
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

    /** @param LengthAwarePaginator<int, mixed> $pages */
    public static function fromPaginator(LengthAwarePaginator $pages): self
    {
        $last = $pages->lastPage();

        return self::from([
            'page' => $pages->currentPage(),
            'lastPage' => $last,
            'firstPageUrl' => self::urlOfPage($pages, 1),
            'previousPageUrl' => $pages->previousPageUrl(),
            'nextPageUrl' => $pages->nextPageUrl(),
            'lastPageUrl' => self::urlOfPage($pages, $last),
        ]);
    }

    /**
     * The address of another page, or none when it is the page shown.
     *
     * @param  LengthAwarePaginator<int, mixed>  $pages
     */
    private static function urlOfPage(LengthAwarePaginator $pages, int $page): string|null
    {
        if (self::isCurrentPage($page, $pages)) {
            return null;
        }

        return $pages->url($page);
    }

    /** @param  \Illuminate\Contracts\Pagination\LengthAwarePaginator<*, *>  $pages */
    private static function isCurrentPage(int $page, \Illuminate\Contracts\Pagination\LengthAwarePaginator $pages): bool
    {
        return $page === $pages->currentPage();
    }
}
