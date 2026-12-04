<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Navigation\Enums\Icon;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\CreationFieldData;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Projects\Contracts\ProjectRowLabel;
use App\Projects\Dtos\ProjectOwner;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Enums\AttentionFilter;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentDraftOfferResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\RecordViewResolver;
use Domain\Documents\Http\View\Document\DocumentRecordView;
use Domain\Documents\Http\View\LibrarySearch;
use Domain\Documents\Http\View\ReportRecordView;
use Domain\Documents\Models\LibraryEntry;
use Domain\Documents\Support\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Documents page: the published documents and reports as one list, newest first, searched by their text and
 * filtered by attention, with the record chosen open beside the list.
 *
 * @extends ListPage<LibraryEntry>
 */
#[TypeScript]
final class DocumentsPage extends ListPage
{
    public const string COMPONENT = 'documents/Index';

    public const string NEW_DOCUMENT = 'document';

    public const string NEW_REPORT = 'report';

    public function __construct(
        // Whether an agent can draft a new document after asking a few questions.
        #[Hidden, Resolver(DocumentDraftOfferResolver::class)]
        public readonly bool $canDraft,
        #[Resolver(RecordViewResolver::class)]
        public readonly DocumentRecordView|ReportRecordView|Optional $record,
        #[Hidden, FromContainer(DocumentRepository::class)]
        public readonly DocumentRepository $documents,
        #[Hidden, FromContainer(ReportRepository::class)]
        public readonly ReportRepository $reports,
        #[Hidden, FromContainer(ProjectRowLabel::class)]
        public readonly ProjectRowLabel $projectLabels,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Documents';
    }

    protected function query(): Builder
    {
        return LibraryEntry::query()->published();
    }

    protected function rowsOf(Collection $items): array
    {
        $words = $this->searchWords();
        $documentIds = $this->idsOf($items, LibraryEntry::DOCUMENT);
        $reportIds = $this->idsOf($items, LibraryEntry::REPORT);
        $documents = $this->documents->cardsOf($documentIds, $words);
        $reports = $this->reports->cardsOf($reportIds, $words);

        $rows = [];

        foreach ($items as $entry) {
            if ($entry->type === LibraryEntry::DOCUMENT) {
                $rows[] = $this->documentRow($documents[$entry->id]);

                continue;
            }

            $rows[] = $this->reportRow($reports[$entry->id]);
        }

        return $rows;
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Docs, 'No documents yet', 'Designs, plans and notes that you and the agents write are kept here.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Docs,
            'Documents',
            'Choose a document or report to read it.',
        );
    }

    protected function actions(): PageActionSetData
    {
        $newReport = PageActionData::dialog('New report', self::NEW_REPORT);

        return PageActionSetData::led($this->newDocumentAction(), [$newReport]);
    }

    protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::line('title', 'Title'),
            CreationFieldData::line('abstract', 'One line about it'),
            CreationFieldData::text('body', 'Text'),
        ];

        $documentUrl = route('documents.create-document', absolute: false);
        $reportUrl = route('documents.create-report', absolute: false);
        $noun = $this->canDraft ? 'document' : null;

        $document = FormData::forRecord(
            self::NEW_DOCUMENT,
            'New document',
            $documentUrl,
            $fields,
            'Create document',
            'Document filed',
        );

        $report = FormData::forRecord(self::NEW_REPORT, 'New report', $reportUrl, $fields, 'Create report', 'Report filed');

        return [
            $document->draftedAs($noun, 'Write it with an agent')->allowingGlobal(),
            $report,
        ];
    }

    protected function selectedKey(): string|null
    {
        if ($this->record instanceof Optional) {
            return null;
        }

        return $this->record->libraryKey();
    }

    /**
     * The library is searched from outside the page, so it shows no field of its own.
     */
    protected function searchLabel(): string|null
    {
        return null;
    }

    protected function searchProvider(): string
    {
        return LibrarySearch::class;
    }

    protected function filterType(): string
    {
        return AttentionFilter::class;
    }

    /**
     * New document, with writing it yourself or with an agent behind its caret when an agent can draft one.
     */
    private function newDocumentAction(): PageActionData
    {
        $newDocument = PageActionData::dialog('New document', self::NEW_DOCUMENT);

        $ways = [
            PageActionData::dialog('Write it yourself', self::NEW_DOCUMENT),
            PageActionData::draft('Write it with an agent', self::NEW_DOCUMENT),
        ];

        $offered = $this->canDraft ? $ways : [];

        return $newDocument->withOptions($offered, 'More ways to make a document');
    }

    /**
     * @param  Collection<int, LibraryEntry>  $items
     * @return list<string>
     */
    private function idsOf(Collection $items, string $type): array
    {
        $ids = $items->where('type', $type)->map(fn (LibraryEntry $entry): string => $entry->id);

        return array_values($ids->all());
    }

    private function documentRow(PublicationCard $card): ListPageRowData
    {
        $menu = new RecordMenuTargetData(DocumentsDomain::DOCUMENT_ACTIONS, DocumentType::linkType(), $card->id);

        return $this->rowOf($card, LibraryEntry::DOCUMENT, 'documents.document', Icon::Docs, $menu);
    }

    private function reportRow(PublicationCard $card): ListPageRowData
    {
        return $this->rowOf($card, LibraryEntry::REPORT, 'documents.report', Icon::File, Optional::create());
    }

    /**
     * A record's row, opening on its own page: the route names the record by its number under the parameter named
     * after its page (document or report); a right click opens the record's context menu, when it has one.
     */
    private function rowOf(
        PublicationCard $card,
        string $type,
        string $route,
        Icon $icon,
        RecordMenuTargetData|Optional $menu,
    ): ListPageRowData {
        $parameter = Str::afterLast($route, '.');
        $address = route($route, [$parameter => $card->number], false);
        $key = "{$type}-{$card->number}";
        $label = "{$type} {$card->number} · {$card->title}";
        $href = $this->keepingListQuery($address);

        return new ListPageRowData($key, $label, $this->summaryOf($card), $href, $icon, contextMenu: $menu);
    }

    /**
     * The line a search found the record by, or its project, or Global for one of no project.
     */
    private function summaryOf(PublicationCard $card): string
    {
        if (! $card->excerpt instanceof Optional && ! $card->foundIn instanceof Optional) {
            return "{$card->foundIn}: {$card->excerpt}";
        }

        $owner = ProjectOwner::fromKey($card->ownerKey);

        return $this->projectLabels->lineFor($owner, '');
    }
}
