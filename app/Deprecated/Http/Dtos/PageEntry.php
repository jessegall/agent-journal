<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Dtos;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Support\Resolver\RecordPage;
use Spatie\LaravelData\Dto;

/**
 * What a page request gives its props' scopes: the project selection the page is read in and the page of records it
 * asks for, read along paths such as page.selection.owner and page.pagination.
 *
 * @deprecated
 */
final class PageEntry extends Dto
{
    public function __construct(
        public readonly ProjectSelection $selection,
        public readonly RecordPage $pagination,
    ) {}
}
