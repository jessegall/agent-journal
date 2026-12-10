<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentHandler;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentHandler;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentHandler;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Documents domain: lasting knowledge about the project, revised and referred to later. The one way in for every other part.
 */
final readonly class DocumentsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateDocumentHandler::class,
            UpdateDocumentHandler::class,
            DeleteDocumentHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateDocumentTool::class,
            UpdateDocumentTool::class,
            DeleteDocumentTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['document' => Document::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new DocumentSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('documents.index', 'Documents', Icon::Documents),
        );
    }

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
     * Gives the document with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Document
    {
        return Document::query()->withId($id)->firstOrFail();
    }

    /**
     * Every document, newest number first, for a list page to page.
     *
     * @return Builder<Document>
     */
    public function listQuery(): Builder
    {
        return Document::query()->newestNumberFirst();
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
        return $this->commands->dispatch(new UpdateDocumentCommand($actor->getKey(), $documentId, $data));
    }

    /**
     * Deletes the document.
     */
    public function delete(Actor $actor, string $documentId): void
    {
        $this->commands->dispatch(new DeleteDocumentCommand($actor->getKey(), $documentId));
    }
}
