<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a list page is in its pages, and the addresses of the pages around it.
 */
#[TypeScript]
final class ListPagePagerData extends JournalData
{
    /**
     * @param  int  $page
     * @param  int  $lastPage
     * @param  Option<string>  $firstPageUrl
     * @param  Option<string>  $previousPageUrl
     * @param  Option<string>  $nextPageUrl
     * @param  Option<string>  $lastPageUrl
     */
    public function __construct(
        public readonly int $page,
        public readonly int $lastPage,
        #[MapOutputName('first_page_url')]
        public readonly Option $firstPageUrl = new None(),
        #[MapOutputName('prev_page_url')]
        public readonly Option $previousPageUrl = new None(),
        #[MapOutputName('next_page_url')]
        public readonly Option $nextPageUrl = new None(),
        #[MapOutputName('last_page_url')]
        public readonly Option $lastPageUrl = new None(),
    ) {}

    /**
     * Makes the pager of a list page from its paginator.
     *
     * @param  LengthAwarePaginator<int, covariant mixed>  $paginator
     * @return self
     */
    public static function fromPaginator(LengthAwarePaginator $paginator): self
    {
        $lastPage = $paginator->lastPage();

        return self::from([
            'page' => $paginator->currentPage(),
            'lastPage' => $lastPage,
            'firstPageUrl' => $paginator->url(1),
            'previousPageUrl' => $paginator->previousPageUrl(),
            'nextPageUrl' => $paginator->nextPageUrl(),
            'lastPageUrl' => $paginator->url($lastPage),
        ]);
    }
}
