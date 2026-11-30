<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf\Http\Pages;

use App\Actors\Contracts\CurrentActor;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;
use Tests\Fixtures\ClientDeclarations\Shelf\ShelfPageData;
use Tests\Fixtures\ClientDeclarations\Shelf\ReaderCalls;
use Tests\Fixtures\ClientDeclarations\Shelf\ShelfRequest;

/**
 * Answers with its own query word, the route's shelf when there is one, and the id of the actor it reads for.
 */
final readonly class ShelfPageBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private CurrentActor $actors,
        private ReaderCalls $calls,
    ) {}

    public function build(SurfaceContext $context): ShelfPageData
    {
        $visit = $context->visit();
        $this->calls->readers[] = 'shelf';
        $request = $this->requests->forVisit(ShelfRequest::class, $visit);

        return ShelfPageData::build()->titles([
            $request->queryWords(),
            $request->shelf(),
            (string) $this->actors->actor()->actorId(),
        ])->finish();
    }
}
