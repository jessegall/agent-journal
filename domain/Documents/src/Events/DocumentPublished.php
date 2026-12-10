<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Records\Contracts\RecordChanged;
use Domain\Documents\Concerns\ChangesDocumentList;
use Domain\Documents\Support\DocumentType;

/**
 * A close published a new revision of a document. It carries ids and numbers, never the text.
 *
 * @deprecated
 */
final readonly class DocumentPublished implements ClientUpdate, DocumentEvent, ListSubjectFact, RecordChanged
{
    use ChangesDocumentList;

    public function __construct(public string $documentId, public int $number, public int $revisionNumber) {}

    public function recordType(): string
    {
        return DocumentType::linkType();
    }

    public function recordId(): string
    {
        return $this->documentId;
    }
}
