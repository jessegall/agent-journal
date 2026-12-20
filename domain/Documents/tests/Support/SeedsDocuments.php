<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Support;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Resources\DocumentResource;

/**
 * Seeds a document of the signed-in actor, and later texts of it.
 */
trait SeedsDocuments
{
    /**
     * What a seeded record says first.
     */
    private const string FIRST_BODY = 'First text.';

    /**
     * A new document.
     */
    private function document(string $body = self::FIRST_BODY): DocumentResource
    {
        $data = CreateDocumentData::new(title: 'Plan', abstract: 'What we do next.', body: $body);

        return $this->dispatch(new CreateDocumentCommand($data));
    }

    /**
     * Writes the text an hour later, so it is a revision of its own.
     */
    private function writeLater(DocumentResource $document, string $body): DocumentResource
    {
        $this->travel(1)->hours();

        return $this->dispatch(new UpdateDocumentCommand($document->id, UpdateDocumentData::new(body: $body)));
    }
}
