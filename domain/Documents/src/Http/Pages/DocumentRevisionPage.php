<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Http\Layouts\DocumentsPageLayout;
use Domain\Documents\Http\Requests\DocumentRevisionRequest;
use Domain\Documents\Http\Resolvers\DocumentRevisionReaderResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One saved revision of a document beside the list, with the way back to the document's current text.
 */
#[TypeScript]
#[Route('/documents/{document}/revisions/{revision}', 'documents.revision')]
final class DocumentRevisionPage extends DocumentsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(DocumentRevisionRequest::class)]
    public DocumentRevisionRequest $request;

    /**
     * The revision's text, who saved it and when.
     */
    #[DataResolver(DocumentRevisionReaderResolver::class, reloadSignals: [DocumentEvent::class])]
    public LiveProp|RecordReaderData $reader;
}
