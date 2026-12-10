<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Documents\Http\Requests\DocumentRequest;

/**
 * The document the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class DocumentReaderResolver implements PageResolver
{
    private const string STATUS = 'Status';

    private const string ABSTRACT = 'Abstract';

    public function __construct(private DocumentRequest $request) {}

    /**
     * The document's reader.
     */
    public function resolve(): RecordReaderData
    {
        $document = $this->request->document();

        return RecordReaderData::titled("Document {$document->number}")
            ->withSubtitle($document->title)
            ->withField(self::STATUS, $document->status->value)
            ->withField(self::ABSTRACT, $document->abstract)
            ->withBody($document->body);
    }
}
