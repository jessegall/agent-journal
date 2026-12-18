<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;

/**
 * The reads and writes of the Documents domain.
 */
final readonly class DocumentsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------
    /**
     * The document with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<DocumentResource>
     */
    public function find(string $id): Option
    {
        return Document::findById($id)->map(static fn(Document $document): DocumentResource => $document->asResource());
    }

    /**
     * Returns the document with the id, and fails when there is none.
     */
    public function findOrFail(string $id): DocumentResource
    {
        return Document::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a document for the actor and gives back its resource.
     */
    public function create(CreateDocumentData $data): DocumentResource
    {
        return $this->commands->dispatch(new CreateDocumentCommand($data));
    }

    /**
     * Updates the document and gives back its resource.
     */
    public function update(string $documentId, UpdateDocumentData $data): DocumentResource
    {
        return $this->commands->dispatch(new UpdateDocumentCommand($documentId, $data));
    }

    /**
     * Deletes the document.
     */
    public function delete(string $documentId): void
    {
        $this->commands->dispatch(new DeleteDocumentCommand($documentId));
    }
}
