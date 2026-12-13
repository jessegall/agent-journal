<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Models\Document;
use Override;

/**
 * The Documents domain: lasting knowledge about the project, revised and referred to later.
 */
final readonly class DocumentsDomain implements Domain
{
    // ----------[ Registration ]----------

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function api(): string
    {
        return DocumentsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateDocumentCommand::class,
            UpdateDocumentCommand::class,
            DeleteDocumentCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateDocumentTool::class,
            UpdateDocumentTool::class,
            DeleteDocumentTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'document' => Document::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new DocumentSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('documents.index', 'Documents', Icon::Documents));
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }
}
