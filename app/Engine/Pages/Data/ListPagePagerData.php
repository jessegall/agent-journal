<?php

declare(strict_types=1);

namespace App\Engine\Pages\Data;

use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Data;

/**
 * Where a list page is in its pages, and the addresses of the pages around it.
 */
final class ListPagePagerData extends Data
{
    public function __construct(
        public readonly int $page,
        public readonly int $lastPage,
        public readonly string|null $previousPageUrl,
        public readonly string|null $nextPageUrl,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     */
    public static function fromPaginator(LengthAwarePaginator $paginator): self
    {
        return new self(
            $paginator->currentPage(),
            $paginator->lastPage(),
            $paginator->previousPageUrl(),
            $paginator->nextPageUrl(),
        );
    }
}
