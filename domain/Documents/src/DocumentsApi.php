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
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Spatie\LaravelData\Optional;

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
        return Document::findById($id)->map(
            static fn (Document $document): DocumentResource => $document->asResource(),
        );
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
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $abstract
     * @param  string|Option<string>|null  $body
     * @return DocumentResource
     */
    public function create(
        string $title,
        string|Option|null $abstract = null,
        string|Option|null $body = null,
    ): DocumentResource {
        $data = CreateDocumentData::from([
            'title' => $title,
            'abstract' => $abstract,
            'body' => $body,
        ]);

        return $this->commands->dispatch(new CreateDocumentCommand($data));
    }

    /**
     * Updates the document and gives back its resource.
     */
    public function update(
        string $documentId,
        string|Optional $title = new Optional(),
        string|Optional $abstract = new Optional(),
        string|Optional $body = new Optional(),
        DocumentStatus|Optional $status = new Optional(),
    ): DocumentResource {
        $data = UpdateDocumentData::from(
            [
                'title' => $title,
                'abstract' => $abstract,
                'body' => $body,
                'status' => $status,
            ],
        );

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
