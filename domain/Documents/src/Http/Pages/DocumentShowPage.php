<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Documents\Http\Layouts\DocumentsPageLayout;
use Domain\Documents\Models\Document;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One document beside the list. Opening it changes nothing.
 */
final class DocumentShowPage extends DocumentsPageLayout
{
    private const string STATUS = 'Status';

    private const string ABSTRACT = 'Abstract';

    protected function selectedKey(Request $request): string|null
    {
        return $this->documentId($request);
    }

    protected function reader(Request $request): Option
    {
        $document = $this->documents->findOrFail($this->documentId($request));
        $reader = RecordReaderData::from([
            'title' => "Document {$document->number}",
            'subtitle' => $document->title,
            'fields' => $this->fieldsOf($document),
            'body' => $document->body,
        ]);

        return Some::create($reader);
    }

    /**
     * The document's short values.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Document $document): array
    {
        return [
            ReaderFieldData::from(['label' => self::STATUS, 'value' => $document->status->value]),
            ReaderFieldData::from(['label' => self::ABSTRACT, 'value' => $document->abstract]),
        ];
    }

    /**
     * The id of the document in the address.
     */
    private function documentId(Request $request): string
    {
        return (string) $request->route('document');
    }
}
