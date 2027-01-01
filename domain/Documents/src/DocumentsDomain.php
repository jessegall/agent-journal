<?php

declare(strict_types=1);

namespace Domain\Documents;

use Domain\Documents\Support\ShownDocumentSource;
use Domain\Questions\QuestionsDomain;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Commands\PublishDocument\PublishDocumentCommand;
use Domain\Documents\Commands\ReadDocument\ReadDocumentCommand;
use Domain\Documents\Commands\RestoreDocument\RestoreDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Http\ChatDocumentSource;
use Domain\Documents\Http\DocumentCard;
use Domain\Documents\Http\DocumentPanelItemSource;
use Domain\Documents\Http\Extensions\NewDocumentSpotlight;
use Domain\Documents\Http\Pages\ChatDocumentPage;
use Domain\Documents\Http\Pages\ChatDocumentsPage;
use Domain\Documents\Http\Pages\ChatReportsPage;
use Domain\Documents\Http\Pages\DocumentCommentsPage;
use Domain\Documents\Http\Pages\DocumentDetailsPage;
use Domain\Documents\Http\Pages\DocumentHistoryPage;
use Domain\Documents\Http\Pages\DocumentRevisionPage;
use Domain\Documents\Http\Pages\DocumentShowPage;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Domain\Documents\Marks\CreatedDocumentMark;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Documents\Mcp\Tools\DeleteDocumentTool;
use Domain\Documents\Mcp\Tools\HandInReportTool;
use Domain\Documents\Mcp\Tools\IndexDocumentsTool;
use Domain\Documents\Mcp\Tools\ReadDocumentTool;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\HandedInReports;
use Domain\Tags\TagsDomain;
use Override;

/**
 * The Documents domain: lasting knowledge about the project, revised and referred to later.
 */
#[Registers(
    models: ['document' => Document::class],
    commands: [
        CreateDocumentCommand::class,
        HandInReportCommand::class,
        DraftDocumentCommand::class,
        PublishDocumentCommand::class,
        ReadDocumentCommand::class,
        RestoreDocumentCommand::class,
        UpdateDocumentCommand::class,
        DeleteDocumentCommand::class,
    ],
    tools: [
        IndexDocumentsTool::class,
        ReadDocumentTool::class,
        CreateDocumentTool::class,
        HandInReportTool::class,
        UpdateDocumentTool::class,
        DeleteDocumentTool::class,
    ],
    pages: [
        DocumentsIndexPage::class,
        DocumentShowPage::class,
        DocumentHistoryPage::class,
        DocumentCommentsPage::class,
        DocumentDetailsPage::class,
        DocumentRevisionPage::class,
        ChatDocumentsPage::class,
        ChatReportsPage::class,
        ChatDocumentPage::class,
    ],
    extensions: [
        ShownDocumentSource::class,
        NewDocumentSpotlight::class,
        DocumentCard::class,
        CreatedDocumentMark::class,
        ChatDocumentSource::class,
        DocumentPanelItemSource::class,
        HandedInReports::class,
    ],
)]
final readonly class DocumentsDomain implements Domain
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
            required: [AgentsDomain::class, InboxesDomain::class],
            optional: [QuestionsDomain::class, ChatDomain::class, CommentsDomain::class, TagsDomain::class],
        );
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
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'documents.index',
                __('documents.navigation.label'),
                Icon::Documents,
                section: NavigationSection::Knowledge,
                position: 20,
                words: [__('documents.navigation.words')],
            ),
        );
    }
}
