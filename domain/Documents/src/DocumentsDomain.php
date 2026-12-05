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
use App\Http\Navigation\Contracts\LoaderProvider;
use App\Http\Navigation\Contracts\MenuProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\Loader;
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
use App\Support\Exports;
use App\Support\ProjectCode;
use App\Support\SearchSource;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Documents\Commands\ChangeDocumentDetails\ChangeDocumentDetailsCommand;
use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
use Domain\Documents\Commands\CloseReport\CloseReportCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\RecoverDocument\RecoverDocumentCommand;
use Domain\Documents\Commands\ReplaceDocumentBody\ReplaceDocumentBodyCommand;
use Domain\Documents\Commands\ReplaceDocumentText\ReplaceDocumentTextCommand;
use Domain\Documents\Commands\SettleDocument\SettleDocumentCommand;
use Domain\Documents\Contracts\Attachments\AttachmentReader;
use Domain\Documents\Contracts\Documents\DocumentReader;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Contracts\Drafts\DraftReader;
use Domain\Documents\Contracts\Drafts\DraftRepository;
use Domain\Documents\Contracts\Reports\ReportReader;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\CloseCard;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Data\DockSuggestion;
use Domain\Documents\Data\DocumentFilters;
use Domain\Documents\Data\DocumentView;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Data\DraftState;
use Domain\Documents\Data\DraftView;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Data\PublicationList;
use Domain\Documents\Data\RecordInspection;
use Domain\Documents\Data\RecordText;
use Domain\Documents\Data\ReportView;
use Domain\Documents\Data\RevisionCard;
use Domain\Documents\Data\RevisionView;
use Domain\Documents\Data\SettlementCard;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Enums\AttentionFilter;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Enums\EditingStatus;
use Domain\Documents\Events\DocumentClosed;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Events\DocumentDraftSaved;
use Domain\Documents\Events\DocumentOpened;
use Domain\Documents\Events\DocumentPublished;
use Domain\Documents\Events\DraftKept;
use Domain\Documents\Events\RecordSettled;
use Domain\Documents\Events\ReportFiled;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Exceptions\ReportMissing;
use Domain\Documents\Exceptions\SettlementRefused;
use Domain\Documents\Exceptions\StaleRead;
use Domain\Documents\Http\Loaders\DocumentPanelLoader;
use Domain\Documents\Http\Loaders\ReportPanelLoader;
use Domain\Documents\Http\Pages\Documents\DocumentHistoryPage;
use Domain\Documents\Http\Pages\Documents\DocumentLinksPage;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Policies\DocumentAdministrationPolicy;
use Domain\Documents\Policies\DocumentPolicy;
use Domain\Documents\Policies\ReportPolicy;
use Domain\Documents\Policies\UploadPolicy;
use Domain\Documents\Support\Document\DocumentReferenceRecognizer;
use Domain\Documents\Support\Document\DocumentSearchAccess;
use Domain\Documents\Support\Document\DocumentSearchProvider;
use Domain\Documents\Support\DocumentDraftBuilder;
use Domain\Documents\Support\DocumentShareProvider;
use Domain\Documents\Support\DocumentType;
use Domain\Documents\Support\Links\DocumentLinkRecords;
use Domain\Documents\Support\Links\ReportLinkRecords;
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
    LoaderProvider,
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
        return 'Documents that keep every revision of their text, and reports filed once.';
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

    public function exports(): Exports
    {
        return Exports::make()
            ->events(
                DocumentCreated::class,
                ReportFiled::class,
                DocumentOpened::class,
                DocumentDraftSaved::class,
                DocumentClosed::class,
                DocumentPublished::class,
                DraftKept::class,
                RecordSettled::class,
            )
            ->contracts(DraftRepository::class, DraftReader::class, DocumentRepository::class, ReportRepository::class)
            ->contracts(AttachmentReader::class, DocumentReader::class, ReportReader::class)
            ->values(
                DockSuggestion::class,
                CloseCard::class,
                RecordInspection::class,
                SettlementCard::class,
                RecordText::class,
                EditingStatus::class,
                DraftState::class,
                DraftView::class,
                RevisionCard::class,
                RevisionView::class,
                DraftReference::class,
                RetainedDraftView::class,
                DraftTarget::class,
                CloseResult::class,
                CloseCause::class,
                CreatedRecord::class,
                AttentionStatus::class,
                AttentionFilter::class,
                DocumentFilters::class,
                PublicationCard::class,
                DocumentView::class,
                PublicationList::class,
                ReportView::class,
            )
            ->commands(
                CreateDocumentCommand::class,
                CreateReportCommand::class,
                OpenDocumentCommand::class,
                ReplaceDocumentBodyCommand::class,
                EditDocumentCommand::class,
                ReplaceDocumentTextCommand::class,
                ChangeDocumentDetailsCommand::class,
                CloseDocumentCommand::class,
                SettleDocumentCommand::class,
                CloseReportCommand::class,
                RecoverDocumentCommand::class,
            )
            ->exceptions(
                SettlementRefused::class,
                StaleRead::class,
                DraftMissing::class,
                DraftHeld::class,
                DraftConflict::class,
                DocumentMissing::class,
                ReportMissing::class,
            )
            ->build();
    }

    public function linkRecords(): array
    {
        return [
            Document::linkType() => DocumentLinkRecords::class,
            Report::linkType() => ReportLinkRecords::class,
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
                [AccessType::Create, AccessType::Edit],
            ),
            new PolicyDefinition(
                DocumentAdministrationPolicy::class,
                [AccessType::Edit],
            ),
            new PolicyDefinition(
                ReportPolicy::class,
                [AccessType::Create, AccessType::Edit],
            ),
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
                Icon::File,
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

    public function loaders(): array
    {
        return [
            Loader::make('document-panel', DocumentPanelLoader::class),
            Loader::make('report-panel', ReportPanelLoader::class),
        ];
    }

    public function navigation(): array
    {
        return [
            NavigationItem::link('library', 'Documents', 'documents.library', Icon::Documents, position: 30),
        ];
    }
}
