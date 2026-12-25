<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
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
        public readonly Option $firstPageUrl,
        #[MapOutputName('prev_page_url')]
        public readonly Option $previousPageUrl,
        #[MapOutputName('next_page_url')]
        public readonly Option $nextPageUrl,
        #[MapOutputName('last_page_url')]
        public readonly Option $lastPageUrl,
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
            'firstPageUrl' => self::queryOf($paginator->url(1)),
            'previousPageUrl' => Option::fromValue($paginator->previousPageUrl())->map(self::queryOf(...)),
            'nextPageUrl' => Option::fromValue($paginator->nextPageUrl())->map(self::queryOf(...)),
            'lastPageUrl' => self::queryOf($paginator->url($lastPage)),
        ]);
    }

    /**
     * The pager of a list that stands whole on one page.
     */
    public static function ofOnePage(): self
    {
        return new self(
            1,
            1,
            new None(),
            new None(),
            new None(),
            new None(),
        );
    }

    /**
     * The address as a link of its query alone, which stays on the page that shows the list, also when another page read
     * it.
     */
    private static function queryOf(string $url): string
    {
        return '?'.Str::after($url, '?');
    }
}
