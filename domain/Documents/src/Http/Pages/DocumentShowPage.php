<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Documents\Http\Layouts\DocumentsPageLayout;
use Domain\Documents\Http\Requests\DocumentRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class DocumentShowPage extends DocumentsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(DocumentRequest::class)]
    public DocumentRequest $request;

    #[RecordReader(DocumentRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
