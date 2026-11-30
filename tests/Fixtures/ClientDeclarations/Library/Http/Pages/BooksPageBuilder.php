<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library\Http\Pages;

use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;
use Tests\Fixtures\ClientDeclarations\Library\BooksPageData;
use Tests\Fixtures\ClientDeclarations\Library\BooksRequest;

final readonly class BooksPageBuilder implements ContextPageBuilder
{
    public function __construct(private PageFormRequests $requests) {}

    public function build(SurfaceContext $context): BooksPageData
    {
        $visit = $context->visit();
        $request = $this->requests->forVisit(BooksRequest::class, $visit);

        return BooksPageData::build()->titles([$request->path()])->finish();
    }
}
