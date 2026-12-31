<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\PagePanelData;
use Domain\Documents\Contracts\DocumentContract;
use Domain\Documents\Contracts\DocumentsApi;
use Domain\Documents\DocumentFilters;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentEvent;
use Domain\TestExtension\Data\NoteDocumentData;
use Domain\TestExtension\Http\Requests\NotesDocumentsRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The newest documents, each of which opens beside this list.
 */
#[TypeScript]
#[RequiresOptionalDomain(DocumentsDomain::class)]
#[PageRequest(NotesDocumentsRequest::class)]
#[Route('/test-notes/documents', 'test-notes.documents')]
class NotesDocumentsPage extends PageObject implements Screen
{
    /**
     * How many documents the list holds.
     */
    private const int LISTED = 30;

    #[Hidden, FromContainer(DocumentsApi::class)]
    public DocumentsApi $documents;

    /**
     * The newest documents the viewer may read.
     *
     * @var LiveProp|list<NoteDocumentData>
     */
    #[Computed, DataCollectionOf(NoteDocumentData::class)]
    #[TypeScriptType('list<'.NoteDocumentData::class.'>')]
    public LiveProp|array $listed {
        get => DataResolver::liveReadOf($this->newest(...), [DocumentEvent::class]);
    }

    /**
     * The words shown while there is no document.
     */
    #[Computed]
    public ClosureLazy|string $emptyTitle {
        get => Lazy::closure(static fn (): string => __('test_extension.documents.empty'));
    }

    /**
     * What the button says that opens a document on its own page.
     */
    #[Computed]
    public ClosureLazy|string $openLabel {
        get => Lazy::closure(static fn (): string => __('test_extension.documents.open'));
    }

    /**
     * The panel the chosen document opens in, closed until one is.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure(fn (): PagePanelData => $this->panelOf());
    }

    /**
     * The title, for the bar at the top and the tab of the browser.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_extension.documents.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'test-notes/Documents';
    }

    /**
     * The page has a header of its own, above the list alone.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * The panel of this page with no document open.
     */
    protected function panelOf(): PagePanelData
    {
        return PagePanelData::from([
            'key' => 'test-notes-documents',
            'label' => __('test_extension.documents.panel'),
            'tabs' => [],
            'closeHref' => route('test-notes.documents'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('test_extension.title'), route('test-notes.index'))];
    }

    /**
     * The newest documents, each with the address that opens it beside the list.
     *
     * @return list<NoteDocumentData>
     */
    private function newest(): array
    {
        $found = $this->documents->findMany(DocumentFilters::all()->withoutReports()->limit(self::LISTED));

        return $found->map($this->lineOf(...))->values()->all();
    }

    /**
     * The document as a line of the list.
     */
    private function lineOf(DocumentContract $document): NoteDocumentData
    {
        return NoteDocumentData::from([
            'title' => $document->title,
            'href' => route('test-notes.documents.show', $document->id),
        ]);
    }
}
