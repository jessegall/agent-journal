<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Http\Pages\Resolver;
use App\Projects\Contracts\ProjectRowLabel;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Http\Requests\ListRecordsRequest;
use Domain\Documents\Http\View\LibraryList;

/**
 * The reports the library's filters find, while the library shows reports.
 *
 * @extends Resolver<LibraryList|null>
 */
final class LibraryReportsResolver extends Resolver
{
    public function __construct(
        private readonly ReportRepository $reports,
        private readonly ProjectRowLabel $projects,
        private readonly ListRecordsRequest $request,
    ) {}

    public function resolve(): LibraryList|null
    {
        if (! $this->request->typeFilter()->isForReports()) {
            return null;
        }

        return LibraryList::ofPublications($this->reports->list($this->request->filters()), $this->projects);
    }
}
