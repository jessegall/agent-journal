<?php

declare(strict_types=1);

namespace Domain\TestExtension\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Support\RecordNumberWriter;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentEvent;
use Domain\TestExtension\Http\Requests\NotesDocumentRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of documents with one of them read in the panel beside it.
 */
#[TypeScript]
#[PageRequest(NotesDocumentRequest::class)]
#[RequiresOptionalDomain(DocumentsDomain::class)]
#[Route('/test-notes/documents/{document}', 'test-notes.documents.show')]
final class NotesDocumentPage extends NotesDocumentsPage
{
    #[Hidden, FromContainer(NotesDocumentRequest::class)]
    public NotesDocumentRequest $request;

    #[Hidden, FromContainer(RecordNumberWriter::class)]
    public RecordNumberWriter $numbers;

    /**
     * The document as it reads in the panel.
     */
    #[Computed]
    public LiveProp|RecordReaderData $record {
        get => DataResolver::liveReadWithLateEvents($this->reading(...), $this->readingEvents(...));
    }

    /**
     * The address of the document's own page, for the button that opens it there.
     */
    #[Computed]
    public ClosureLazy|string $documentHref {
        get => Lazy::closure(fn (): string => $this->request->document()->address());
    }

    /**
     * The panel with the document open.
     */
    #[Override]
    protected function panelOf(): PagePanelData
    {
        return PagePanelData::from([
            ...parent::panelOf()->only('key', 'label', 'tabs', 'closeHref')->toArray(),
            'openKey' => 'document',
            'hasCustomHeader' => true,
        ]);
    }

    /**
     * The document with its text.
     */
    private function reading(): RecordReaderData
    {
        return $this->request->document()->reading($this->numbers);
    }

    /**
     * The broadcasts after which the document is read again.
     *
     * @return list<string>
     */
    private function readingEvents(): array
    {
        $reference = $this->request->document()->reference();

        return DataResolver::broadcastNamesAt([DocumentEvent::class], [$reference]);
    }
}
