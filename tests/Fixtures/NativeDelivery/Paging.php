<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class Paging
{
    /**
     * @param  LengthAwarePaginator<int, mixed>  $pages
     * @return array<string, mixed>
     */
    public function pager(LengthAwarePaginator $pages): array
    {
        $next = $pages->url($pages->currentPage() + 1);

        return [
            'last_page' => $pages->lastPage(),
            'next_page_url' => $next,
        ];
    }
}
