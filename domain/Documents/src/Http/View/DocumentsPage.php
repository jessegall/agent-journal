<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use App\Http\Components\Layout\Contracts\ProjectRowLabel;
use App\Navigation\Contracts\DraftProducers;
use App\Values\ProjectOwner;
use Domain\Documents\Contracts\Documents\DocumentResolver;
use Domain\Documents\Contracts\Reports\ReportResolver;
use Domain\Documents\Data\DocumentFilters;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Enums\LibraryTypeFilter;
use Domain\Documents\Http\Requests\ListRecordsRequest;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Documents page: the library's filters and type, the documents and reports they find, and the document or report
 * open on its own page beside them.
 */
#[TypeScript]
final class DocumentsPage extends Data
{
    public readonly DocumentFilters $filters;

    public readonly LibraryTypeFilter $type;

    public readonly Lazy|LibraryList|null $documents;

    public readonly Lazy|LibraryList|null $reports;

    public readonly Lazy|DocumentView|ReportView|null $shown;

    /** Whether an agent can draft a new document after asking a few questions. */
    public readonly bool $canDraft;

    public readonly Lazy|DocumentRecordView|ReportRecordView|null $record;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(DocumentResolver::class)]
        public readonly DocumentResolver $documentResolver,
        #[Hidden, FromContainer(ReportResolver::class)]
        public readonly ReportResolver $reportResolver,
        #[Hidden, FromContainer(ProjectRowLabel::class)]
        public readonly ProjectRowLabel $projectLabels,
        #[Hidden, FromContainer(DraftProducers::class)]
        public readonly DraftProducers $producers,
        #[Hidden, FromContainer(ListRecordsRequest::class)]
        public readonly ListRecordsRequest $request,
        #[Hidden, FromContainer(DocumentRecordRead::class)]
        public readonly DocumentRecordRead $documentRead,
        #[Hidden, FromContainer(ReportRecordRead::class)]
        public readonly ReportRecordRead $reportRead,
        #[Hidden]
        public readonly RecordPageRequest|null $recordRequest = null,
    ) {
        $this->filters = $this->request->filters();
        $this->type = $this->request->typeFilter();
        $this->canDraft = $this->producers->offersGuided('document');
        $this->documents = Lazy::closure(fn () => $this->resolveDocuments());
        $this->reports = Lazy::closure(fn () => $this->resolveReports());
        $this->shown = Lazy::closure(fn () => $this->resolveShown());
        $this->record = Lazy::closure(fn () => $this->resolveRecord());
    }

    // ----------[ Resolvers ]----------

    private function resolveDocuments(): LibraryList|null
    {
        return $this->type->isForDocuments() ? $this->listOf($this->documentResolver->list($this->filters)) : null;
    }

    private function resolveReports(): LibraryList|null
    {
        return $this->type->isForReports() ? $this->listOf($this->reportResolver->list($this->filters)) : null;
    }

    private function resolveShown(): DocumentView|ReportView|null
    {
        $document = $this->request->documentNumber();

        if ($document !== null) {
            return $this->documentResolver->show($document);
        }

        $report = $this->request->reportNumber();

        return $report === null ? null : $this->reportResolver->show($report);
    }

    private function listOf(PublicationList $list): LibraryList
    {
        return LibraryList::from([
            'rows' => array_map(fn (PublicationCard $card) => [
                'card' => $card,
                'project' => $this->projectLabels->labelFor(ProjectOwner::fromKey($card->ownerKey)),
            ], $list->rows),
            'next' => $list->next,
            'total' => $list->total,
        ]);
    }

    private function resolveRecord(): DocumentRecordView|ReportRecordView|null
    {
        if ($this->recordRequest === null) {
            return null;
        }

        if ($this->recordRequest->isForReport()) {
            return $this->reportRead->read($this->recordRequest);
        }

        return $this->documentRead->read($this->recordRequest);
    }
}
