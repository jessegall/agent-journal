<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Contracts\ProjectRowLabel;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Http\Requests\ListRecordsRequest;
use Domain\Documents\Http\View\LibraryList;

/**
 * The documents the library's filters find, while the library shows documents.
 *
 * @extends Resolver<LibraryList|null>
 */
final class LibraryDocumentsResolver extends Resolver
{
    public function __construct(
        private readonly DocumentRepository $documents,
        private readonly ProjectRowLabel $projects,
        private readonly ListRecordsRequest $request,
    ) {}

    public function resolve(): LibraryList|null
    {
        if (! $this->request->typeFilter()->isForDocuments()) {
            return null;
        }

        return LibraryList::ofPublications($this->documents->list($this->request->filters()), $this->projects);
    }
}
