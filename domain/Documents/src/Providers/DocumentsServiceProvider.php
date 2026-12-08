<?php

declare(strict_types=1);

namespace Domain\Documents\Providers;

use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\ReadEntitlement;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Domains\ScriptClassRegistry;
use App\Http\ChildPages\ChildPageRegistry;
use App\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Records\Contracts\ChangeFeed;
use App\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use App\Sessions\Contracts\CurrentSession;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\ProjectCode;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Contracts\Attachments\AttachmentReader as AttachmentReaderContract;
use Domain\Documents\Contracts\Documents\DocumentReader as DocumentReaderContract;
use Domain\Documents\Contracts\Documents\DocumentRepository as DocumentResolverContract;
use Domain\Documents\Contracts\Drafts\DraftRepository as DraftResolverContract;
use Domain\Documents\Contracts\Reports\ReportReader as ReportReaderContract;
use Domain\Documents\Contracts\Reports\ReportRepository as ReportResolverContract;
use Domain\Documents\Events\DocumentPublished;
use Domain\Documents\Http\Layouts\Documents\DocumentShowPageLayout;
use Domain\Documents\Http\Layouts\Documents\ReportShowPageLayout;
use Domain\Documents\Http\Pages\Documents\DocumentDetailsPage;
use Domain\Documents\Http\Pages\Documents\DocumentHistoryPage;
use Domain\Documents\Http\Pages\Documents\DocumentLinksPage;
use Domain\Documents\Http\Pages\Documents\DocumentTextPage;
use Domain\Documents\Http\Pages\Documents\ReportDetailsPage;
use Domain\Documents\Http\Pages\Documents\ReportLinksPage;
use Domain\Documents\Http\Pages\Documents\ReportTextPage;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\Report;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Models\TextUploadChunk;
use Domain\Documents\Policies\DocumentPolicy;
use Domain\Documents\Queries\ReportNotificationTargetQuery;
use Domain\Documents\Repositories\DocumentRepository;
use Domain\Documents\Repositories\DraftRepository;
use Domain\Documents\Repositories\ReportRepository;
use Domain\Documents\Repositories\Support\AttachmentReader;
use Domain\Documents\Repositories\Support\DocumentReader;
use Domain\Documents\Repositories\Support\ReportReader;
use Domain\Documents\Support\DocumentChangeSource;
use Domain\Documents\Support\DocumentSummaryProvider;
use Domain\Documents\Support\ReportChangeSource;
use Domain\Documents\Support\ReportSummaryProvider;
use Domain\Documents\Support\UploadStore;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\ServiceProvider;

/**
 * Where the Documents domain binds its contracts, link types, routes and console commands.
 */
final class DocumentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DocumentResolverContract::class, DocumentRepository::class);
        $this->app->bind(DraftResolverContract::class, DraftRepository::class);
        $this->app->bind(ReportResolverContract::class, ReportRepository::class);
        $this->app->scoped(AttachmentReaderContract::class, AttachmentReader::class);
        $this->app->scoped(DocumentReaderContract::class, DocumentReader::class);
        $this->app->scoped(ReportReaderContract::class, ReportReader::class);
    }

    public function boot(
        ScriptClassRegistry $scriptClasses,
        ChildPageRegistry $children,
        ReadEntitlementRegistry $reads,
        RecordSummaryRegistryContract $summaries,
        NotificationTargetRegistryContract $notificationTargets,
        ChangeFeed $changes,
    ): void {
        $scriptClasses->register(
            CreateDocumentCommand::class,
            CreateReportCommand::class,
            DocumentPublished::class,
        );

        $this->registerChangeFeeds($changes);

        $this->registerRecordReaders($notificationTargets, $summaries);
        $reads->declare('retained_drafts_read', ReadEntitlement::grant(DocumentPolicy::class, AccessType::Edit));

        $this->registerUploads();

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
        $this->registerChildPages($children);
        $this->commands(ProjectCode::consoleCommandsBeside(__DIR__));
    }

    private function registerUploads(): void
    {
        $this->registerUploadScopes();
        $this->callAfterResolving(Schedule::class, $this->pruneUploadsDaily(...));
    }

    /**
     * Whether someone acts and may administer documents, who then reads every retained draft.
     */
    private function administersDocuments(): bool
    {
        $hasActor = $this->app->make(CurrentActor::class)->hasActor();

        $gate = $this->app->make(Gate::class);

        return $hasActor && $gate->allows(AccessType::AdministerDocuments->ability(), Document::class);
    }

    /**
     * @param  Builder<RetainedDraft>  $drafts
     */
    private function limitDrafts(Builder $drafts): void
    {
        if ($this->administersDocuments()) {
            return;
        }

        if (! $this->app->make(CurrentSession::class)->hasSession()) {
            $drafts->whereKey([]);

            return;
        }

        $this->app->make(SessionProvenance::class)->limitToCurrentSession($drafts);
    }

    private function pruneUploadsDaily(Schedule $schedule): CallbackEvent
    {
        return $schedule->call(fn (UploadStore $uploads) => $uploads->pruneExpired())->daily();
    }

    private function registerChangeFeeds(ChangeFeed $changes): void
    {
        $changes->register(DocumentChangeSource::class);
        $changes->register(ReportChangeSource::class);
    }

    private function registerRecordReaders(
        NotificationTargetRegistryContract $notificationTargets,
        RecordSummaryRegistryContract $summaries,
    ): void {
        $notificationTargets->register(ReportNotificationTargetQuery::KEY, ReportNotificationTargetQuery::class);
        $summaries->register(Document::linkType(), DocumentSummaryProvider::class);
        $summaries->register(Report::linkType(), ReportSummaryProvider::class);
    }

    private function registerUploadScopes(): void
    {
        TextUpload::addGlobalScope(
            TextUpload::SESSION_SCOPE,
            fn (Builder $uploads) => $this->app->make(SessionProvenance::class)->limitToCurrentSession($uploads),
        );

        TextUploadChunk::addGlobalScope(TextUpload::SESSION_SCOPE, fn (Builder $chunks) => $chunks->whereHas('upload'));
        TextUpload::deleting(fn (TextUpload $upload) => $this->app->make(SessionProvenance::class)->forget($upload));
        RetainedDraft::addGlobalScope(RetainedDraft::DRAFT_SCOPE, $this->limitDrafts(...));
    }

    private function registerChildPages(ChildPageRegistry $children): void
    {
        $children->add(DocumentShowPageLayout::class, DocumentTextPage::class);
        $children->add(DocumentShowPageLayout::class, DocumentHistoryPage::class);
        $children->add(DocumentShowPageLayout::class, DocumentLinksPage::class);
        $children->add(DocumentShowPageLayout::class, DocumentDetailsPage::class);
        $children->add(ReportShowPageLayout::class, ReportTextPage::class);
        $children->add(ReportShowPageLayout::class, ReportLinksPage::class);
        $children->add(ReportShowPageLayout::class, ReportDetailsPage::class);
    }
}
