<?php

declare(strict_types=1);

namespace Domain\Documents;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Concerns\HasLinkRecords;
use App\Domains\Concerns\HasStates;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\DraftBuilderProvider;
use App\Http\Navigation\Contracts\MenuProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\Menu;
use App\Http\Navigation\Declarations\MenuItem;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Mcp\Resources\JournalResource;
use App\Mcp\Tools\JournalTool;
use App\Records\Contracts\BaseStateProvider;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\ShareRecordContributor;
use App\Records\Contracts\StateProvider;
use App\Records\Dtos\ShareRecordDefinition;
use App\Support\ProjectCode;
use App\Support\SearchSource;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Documents\Http\Pages\Documents\DocumentHistoryPage;
use Domain\Documents\Http\Pages\Documents\DocumentLinksPage;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Policies\DocumentPolicy;
use Domain\Documents\Policies\ReportPolicy;
use Domain\Documents\Policies\RetainedDraftPolicy;
use Domain\Documents\Policies\UploadPolicy;
use Domain\Documents\Support\Document\DocumentReferenceRecognizer;
use Domain\Documents\Support\Document\DocumentSearchAccess;
use Domain\Documents\Support\Document\DocumentSearchProvider;
use Domain\Documents\Support\DocumentDraftBuilder;
use Domain\Documents\Support\DocumentShareProvider;
use Domain\Documents\Support\DocumentType;
use Domain\Documents\Support\Links\DocumentLinkSource;
use Domain\Documents\Support\Links\ReportLinkSource;
use Domain\Documents\Support\Mcp\OpenReportsOverview;
use Domain\Documents\Support\Menus\DocumentMenuSubject;
use Domain\Documents\Support\Menus\DocumentMenuSubjectResolver;
use Domain\Documents\Support\Report\ReportReferenceRecognizer;
use Domain\Documents\Support\Report\ReportSearchAccess;
use Domain\Documents\Support\Report\ReportSearchProvider;
use Domain\Documents\Support\ReportShareProvider;
use Domain\Documents\Support\States\DocumentRootState;
use Domain\Documents\Support\States\EditDocumentState;

final class DocumentsDomain extends Domain implements
    BaseStateProvider,
    DraftBuilderProvider,
    LinkRecordProvider,
    McpToolProvider,
    MenuProvider,
    NavigationProvider,
    PolicyProvider,
    ShareRecordContributor,
    StateProvider
{
    use HasLinkRecords;
    use HasStates;

    /**
     * The full key of a document's actions menu.
     */
    public const string DOCUMENT_ACTIONS = 'documents.document-actions';

    private const string SHARE_LINKED_RECORD = 'share-linked-record';

    public function description(): string
    {
        return 'Documents and reports';
    }

    public function draftBuilders(): array
    {
        return ['document' => DocumentDraftBuilder::class];
    }

    public function requires(): array
    {
        return [
            ChatDomain::class,
            CommentsDomain::class,
        ];
    }

    public function linkRecords(): array
    {
        return [
            Document::linkType() => DocumentLinkSource::class,
            Report::linkType() => ReportLinkSource::class,
        ];
    }

    /**
     * Closed documents and filed reports may be shared, as roots or as linked records the owner selects.
     */
    public function shareRecords(): array
    {
        return [
            new ShareRecordDefinition(
                Document::linkType(),
                Document::class,
                DocumentShareProvider::class,
                [self::SHARE_LINKED_RECORD],
            ),
            new ShareRecordDefinition(
                Report::linkType(),
                Report::class,
                ReportShareProvider::class,
                [self::SHARE_LINKED_RECORD],
            ),
        ];
    }

    public function baseStates(): array
    {
        return [DocumentRootState::class];
    }

    public function states(): array
    {
        return [
            DocumentRootState::class,
            EditDocumentState::class,
        ];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                DocumentPolicy::class,
                [AccessType::Create, AccessType::Edit, AccessType::AdministerDocuments],
            ),
            new PolicyDefinition(
                ReportPolicy::class,
                [AccessType::Create, AccessType::Edit],
            ),
            new PolicyDefinition(RetainedDraftPolicy::class, [AccessType::Read, AccessType::Edit]),
            new PolicyDefinition(
                UploadPolicy::class,
                [AccessType::Create, AccessType::Edit],
            ),
        ];
    }

    public function mcpTools(): array
    {
        return ProjectCode::in($this->mcpRoot('Tools'), JournalTool::class);
    }

    public function mcpResources(): array
    {
        return ProjectCode::in($this->mcpRoot('Resources'), JournalResource::class);
    }

    public function overviewContributions(): array
    {
        return [OpenReportsOverview::class];
    }

    public function searchSources(): array
    {
        return [
            SearchSource::make(
                'document',
                'Documents',
                Icon::Documents,
                DocumentSearchAccess::class,
                DocumentSearchProvider::class,
                DocumentReferenceRecognizer::class,
            ),
            SearchSource::make(
                'report',
                'Reports',
                Icon::Report,
                ReportSearchAccess::class,
                ReportSearchProvider::class,
                ReportReferenceRecognizer::class,
            ),
        ];
    }

    /**
     * The actions menu of one document, opened from its actions button on its page or its row in the library, or by a
     * right click on the row; other domains may join it by its full key, documents.document-actions.
     */
    public function menus(): array
    {
        return [
            Menu::record('document-actions', 'Document actions', 'document')
                ->forSubject(DocumentType::linkType(), DocumentMenuSubject::class, DocumentMenuSubjectResolver::class),
        ];
    }

    public function menuItems(): array
    {
        return [
            MenuItem::opens('document-links', 'Links', self::DOCUMENT_ACTIONS, DocumentLinksPage::ROUTE)
                ->inGroup('open', 10),
            MenuItem::opens('document-history', 'History', self::DOCUMENT_ACTIONS, DocumentHistoryPage::ROUTE)
                ->inGroup('open', 20),
            MenuItem::sends('document-edit', 'Edit', self::DOCUMENT_ACTIONS, 'documents.open-document')
                ->inGroup('edit', 30),
        ];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('library', 'Documents', 'documents.library', Icon::Documents, position: 30),
        ];
    }
}
