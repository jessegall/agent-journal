<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Revisions;

use App\Web\Creation\SurfaceContext;
use Domain\Documents\Http\Pages\Revisions\Show as RevisionPageData;

use App\Reads\PageFormRequests;
use App\Support\Layout\DeclaredLayoutData;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Domain\Documents\Contracts\Documents\DocumentResolver;
use Domain\Documents\Http\Pages\Revisions\RevisionsShow;
use Domain\Documents\Http\Requests\RevisionPageRequest;
use Illuminate\Http\Request;

/**
 * One revision of a document, read by its document and revision numbers.
 */
final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private DocumentResolver $documents,
        private RevisionsShow $page,
    ) {}

    public function build(SurfaceContext $context): RevisionPageData
    {
        $visit = $context->visit();

        return RevisionPageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): DeclaredLayoutData
    {
        $input = $this->requests->forVisit(RevisionPageRequest::class, $visit);

        return $this->page->of(
            $this->documents->revision($input->documentNumber(), $input->revisionNumber()),
        );
    }
}
