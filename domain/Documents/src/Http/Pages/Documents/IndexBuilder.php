<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Web\Creation\SurfaceContext;
use Domain\Documents\Http\Pages\Documents\Index as LibraryPageData;

use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Domain\Documents\Http\Pages\Support\LibraryLayout;
use Domain\Documents\Http\Requests\ListRecordsRequest;

/**
 * The library: one page of its documents, its reports or both, as the type choice asks, under the search and attention
 * filters of the window's query.
 */
final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(private LibraryLayout $library, private PageFormRequests $requests) {}

    public function build(SurfaceContext $context): LibraryPageData
    {
        $visit = $context->visit();

        $input = $this->requests->forVisit(ListRecordsRequest::class, $visit);

        return LibraryPageData::build()
            ->shown($this->library->layout($input->filters(), $input->typeFilter()))
            ->finish();
    }
}
