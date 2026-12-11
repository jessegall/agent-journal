<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use PhpOption\Option;

/**
 * The reads and writes of the Documents domain.
 */
final readonly class DocumentsStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The document with the id, if there is one.
     *
     * @return Option<Document>
     */
    public function find(string $id): Option
    {
        return Document::findById($id);
    }

    /**
     * Returns the document with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Document
    {
        return Document::query()->withId($id)->firstOrFail();
    }

    /**
     * Every document, newest number first, for a list page to page.
     *
     * @return ListQuery<Document>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Document::query()->newestNumberFirst());
    }

    // ----------[ Writes ]----------

    /**
     * Creates a document for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateDocumentData $data): DocumentResource
    {
        return $this->commands->dispatch(new CreateDocumentCommand($actor->getKey(), $data));
    }

    /**
     * Updates the document and gives back its resource.
     */
    public function update(Actor $actor, string $documentId, UpdateDocumentData $data): DocumentResource
    {
        return $this->commands->dispatch(new UpdateDocumentCommand(
            $actor->getKey(),
            $documentId,
            $data,
        ));
    }

    /**
     * Deletes the document.
     */
    public function delete(Actor $actor, string $documentId): void
    {
        $this->commands->dispatch(new DeleteDocumentCommand($actor->getKey(), $documentId));
    }
}
