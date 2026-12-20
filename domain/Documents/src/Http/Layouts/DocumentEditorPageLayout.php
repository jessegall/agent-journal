<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Http\Dto\EditorCommandSet;
use App\Http\Layouts\RecordEditorPageLayout;
use App\Http\Requests\WrittenTextRequest;
use Domain\Documents\Commands\PublishDocument\PublishDocumentCommand;
use Domain\Documents\Commands\RestoreDocument\RestoreDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Http\Requests\DocumentRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The full page a document is read and written on.
 */
abstract class DocumentEditorPageLayout extends RecordEditorPageLayout
{
    #[Hidden, FromContainer(DocumentRequest::class)]
    public DocumentRequest $request;

    #[Override]
    final protected function textRequest(): WrittenTextRequest
    {
        return $this->request;
    }

    #[Override]
    final protected function commands(): EditorCommandSet
    {
        return new EditorCommandSet(
            UpdateDocumentCommand::class,
            PublishDocumentCommand::class,
            RestoreDocumentCommand::class,
        );
    }

    #[Override]
    final protected function routeName(): string
    {
        return 'documents';
    }

    #[Override]
    final protected function listTitle(): string
    {
        return __('documents.title');
    }

    #[Override]
    final protected function panelLayout(): string
    {
        return DocumentPanelPageLayout::class;
    }

    #[Override]
    final protected function routeValues(): array
    {
        return ['document' => $this->request->recordId()];
    }

    #[Override]
    final protected function reloadSignals(): array
    {
        return [DocumentEvent::class];
    }
}
