<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Http\Requests\UpdateDocumentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Edit, Settle and Reopen actions of a document's reader.
 */
final readonly class UpdateDocumentController
{
    public function __construct(
        private DocumentsStore $documents,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Changes the document as the request asks and goes back to the page, saying it is saved.
     */
    public function __invoke(UpdateDocumentRequest $request): RedirectResponse
    {
        $updated = $this->documents->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->savedNotice());
    }
}
