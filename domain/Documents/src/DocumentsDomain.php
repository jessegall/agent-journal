<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Http\DocumentCard;
use Domain\Documents\Http\Pages\ChatDocumentPage;
use Domain\Documents\Http\Pages\ChatDocumentsPage;
use Domain\Documents\Http\Pages\DocumentRevisionPage;
use Domain\Documents\Http\Pages\DocumentShowPage;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Mcp\Tools\IndexDocumentsTool;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Models\Document;
use Override;

/**
 * The Documents domain: lasting knowledge about the project, revised and referred to later.
 */
final readonly class DocumentsDomain implements ActionMarkProvider, Domain, RecordCardProvider, ScreenProvider
{
    #[Override]
    public function title(): string
    {
        return __('documents.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('documents.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                AgentsDomain::class,
            ],
            optional: [
                ChatDomain::class,
            ],
        );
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
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('documents.mark.request'), Icon::Documents);

        return [
            new ActionDefinition('documents', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexDocumentsTool::class,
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
        return [];
    }

    #[Override]
    public function screens(): array
    {
        return [
            DocumentsIndexPage::class,
            DocumentShowPage::class,
            DocumentRevisionPage::class,
            ChatDocumentsPage::class,
            ChatDocumentPage::class,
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

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('documents.index', __('documents.navigation.label'), Icon::Documents, section: NavigationSection::Knowledge, position: 20));
    }

    #[Override]
    public function recordCards(): array
    {
        return [
            DocumentCard::class,
        ];
    }
}
