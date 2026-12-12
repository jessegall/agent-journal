<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Models\Document;

/**
 * The Documents domain: lasting knowledge about the project, revised and referred to later.
 */
final readonly class DocumentsDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function commands(): array
    {
        return [
            CreateDocumentCommand::class,
            UpdateDocumentCommand::class,
            DeleteDocumentCommand::class,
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'document' => Document::class,
        ];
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
            new NavigationItem(
                'documents.index',
                'Documents',
                Icon::Documents,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
