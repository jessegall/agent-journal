<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\Contracts\Prunable;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Projects\Enums\FolderReportStatus;
use App\Deprecated\Projects\Enums\ProjectExportAttemptStatus;
use App\Deprecated\Projects\Events\ProjectExportAttemptChanged;
use App\Deprecated\Projects\Exceptions\FolderReportRefused;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Models\Concerns\Api\ProjectExportAttemptRelationApi;
use App\Deprecated\Projects\Resources\ProjectExportAttemptResource;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Deprecated\Projects\Models\HostMachineFolder;

/**
 * The owner's request to add a folder by its one-line script: it waits for the script to report the folder's real
 * path with its one-time code, of which only a digest is kept, then for the owner to confirm that path.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $code_digest
 * @property ProjectExportAttemptStatus $status
 * @property string|null $folder_name
 * @property string|null $reported_path
 * @property string|null $export_id
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $host_machine_name
 * @property string|null $report_status_digest
 * @property string|null $folder_key_digest
 * @property-read HostMachineFolder|null $hostMachineFolder
 * @property-read HostMachineFolder|null $linkedFolder
 * @property-read RecordMetadata $record_metadata
 * @property-read FolderReportStatus $report_status
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProjectExportAttempt extends JournalModel implements Prunable, RootModel
{
    use BelongsToOneActor;
    use Linkable;
    use MassPrunable;
    use ProjectExportAttemptRelationApi;

    /**
     * How long the script may take to report, and then the owner to confirm what it reported.
     */
    public const int MINUTE_LIMIT = 10;

    /**
     * The most open requests of an actor that a new request cancels at once.
     */
    public const int OPEN_LIMIT = 50;

    protected function casts(): array
    {
        return [
            'status' => ProjectExportAttemptStatus::class,
            'expires_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A request of the actor, by the digest of its one-time code, with the name of the folder the browser chose when
     * it had a chooser.
     */
    public static function create(ActorReference $actor, string $codeDigest, string|null $folderName = null): self
    {
        $attempt = new self();
        $attempt->prepare($actor, $codeDigest, $folderName);
        $attempt->saveAndAssert();
        $attempt->raise(new ProjectExportAttemptChanged($attempt->id, $attempt->status));

        return $attempt;
    }

    // ----------[ Mutations ]----------

    /**
     * The script reported the folder's real path, and the name of its machine and the digest of the folder key it
     * made when that is not the journal's: its code is spent, and the owner has a fresh while to confirm.
     */
    public function recordPath(string $path, string|null $hostMachineName = null, string|null $folderKeyDigest = null): void
    {
        $this->assertCanReport();
        $this->setReport($path, $hostMachineName, $folderKeyDigest);
        $this->saveAndAssert();
        $this->raise(new ProjectExportAttemptChanged($this->id, $this->status));
    }

    /**
     * The owner confirmed the reported folder under the export id, which lists it for the updater.
     *
     * @throws ProjectFolderRefused when nothing was reported, or the request ended
     */
    public function confirm(string $exportId): void
    {
        $this->assertReported();
        $this->export_id = $exportId;
        $this->status = ProjectExportAttemptStatus::Confirmed;
        $this->saveAndAssert();
        $this->raise(new ProjectExportAttemptChanged($this->id, $this->status));
    }

    /**
     * The owner confirmed a folder on another machine, which is linked as its own project.
     *
     * @throws ProjectFolderRefused when nothing was reported, or the request ended
     */
    public function confirmLink(): void
    {
        $this->assertReported();
        $this->status = ProjectExportAttemptStatus::Confirmed;
        $this->saveAndAssert();
        $this->raise(new ProjectExportAttemptChanged($this->id, $this->status));
    }

    /**
     * The owner gave up the request, or replaced it with a new one; a confirmed request stays confirmed.
     */
    public function cancel(): void
    {
        if (! $this->status->isOpen()) {
            return;
        }

        $this->code_digest = null;
        $this->reported_path = null;
        $this->status = ProjectExportAttemptStatus::Cancelled;
        $this->saveAndAssert();
        $this->raise(new ProjectExportAttemptChanged($this->id, $this->status));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the folder was reported from another machine than the journal's.
     */
    public function isFromHostMachine(): bool
    {
        return $this->host_machine_name !== null;
    }

    /**
     * Whether the request still waits for its script or its confirmation and has not run out of time.
     */
    public function isLive(): bool
    {
        return $this->status->isOpen() && $this->expires_at->isFuture();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectExportAttemptResource
    {
        return ProjectExportAttemptResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<FolderReportStatus, never>
     */
    protected function reportStatus(): Attribute
    {
        return Accessor::get($this->reportStatusNow(...));
    }

    // ----------[ Relations ]----------

    /**
     * The linked folder, of any actor, whose folder key this attempt reported.
     *
     * @return HasOne<HostMachineFolder, $this>
     */
    public function linkedFolder(): HasOne
    {
        return $this->hasOne(HostMachineFolder::class, 'key_digest', 'folder_key_digest')->acrossActors()->linked();
    }

    /**
     * @return BelongsTo<HostMachineFolder, $this>
     */
    public function hostMachineFolder(): BelongsTo
    {
        return $this->belongsTo(HostMachineFolder::class, 'folder_key_digest', 'key_digest');
    }

    // ----------[ Asserts ]----------

    /**
     * @phpstan-assert string $this->code_digest
     */
    private function assertCanReport(): void
    {
        if ($this->isExportCodeUnavailable()) {
            throw FolderReportRefused::codeUnknown();
        }
    }

    /**
     * @throws ProjectFolderRefused when the request ended or its script reported nothing yet
     */
    public function assertReported(): void
    {
        if ($this->isExportConfirmationUnavailable()) {
            throw ProjectFolderRefused::attemptEnded();
        }
    }

    // ----------[ Internals ]----------

    /**
     * How the folder report stands for its waiting reader, by the attempt's status.
     */
    private function reportStatusNow(): FolderReportStatus
    {
        return match ($this->status) {
            ProjectExportAttemptStatus::Waiting => FolderReportStatus::Unavailable,
            ProjectExportAttemptStatus::Reported => $this->isLive()
                ? FolderReportStatus::Waiting
                : FolderReportStatus::Expired,
            ProjectExportAttemptStatus::Confirmed => FolderReportStatus::Confirmed,
            ProjectExportAttemptStatus::Cancelled => FolderReportStatus::Refused,
        };
    }

    private function setReport(string $path, string|null $hostMachineName = null, string|null $folderKeyDigest = null): void
    {
        $this->report_status_digest = self::reportStatusDigestOf($this->code_digest);
        $this->code_digest = null;
        $this->reported_path = $path;
        $this->host_machine_name = $hostMachineName;
        $this->folder_key_digest = $folderKeyDigest;
        $this->status = ProjectExportAttemptStatus::Reported;
        $this->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTE_LIMIT);
    }

    private function prepare(ActorReference $actor, string $codeDigest, string|null $folderName = null): void
    {
        $this->belongTo($actor);
        $this->code_digest = $codeDigest;
        $this->status = ProjectExportAttemptStatus::Waiting;
        $this->folder_name = $folderName;
        $this->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTE_LIMIT);
    }

    // ----------[ Queries ]----------

    private static function reportStatusDigestOf(string $codeDigest): string
    {
        return hash('sha256', 'folder-report-status:'.$codeDigest);
    }

    // ----------[ Scopes ]----------

    /**
     * The requests whose ten minutes have passed by the time given.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expiredAt(Builder $query, CarbonImmutable $now): void
    {
        $query->where('expires_at', '<', $now);
    }

    /**
     * The request still waiting on the code of this digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function waitingOn(Builder $query, string $codeDigest): void
    {
        $query->where('code_digest', $codeDigest)->where('status', ProjectExportAttemptStatus::Waiting);
    }

    /**
     * The request of any actor still waiting on the code of this digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function waitingOnCodeOfAnyActor(Builder $query, string $digest): void
    {
        $query->acrossActors()->waitingOn($digest);
    }

    /**
     * The open requests a new request cancels, at most as many as it cancels at once.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function openBatch(Builder $query): void
    {
        $query->open()->limit(self::OPEN_LIMIT);
    }

    /**
     * The requests still open: waiting on their script, or reported and waiting on the owner.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', [ProjectExportAttemptStatus::Waiting, ProjectExportAttemptStatus::Reported]);
    }

    /**
     * The newest request first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('created_at');
    }

    /**
     * The attempt whose folder report status was published for that code digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function reportedWith(Builder $query, string $codeDigest): void
    {
        $query->where('report_status_digest', self::reportStatusDigestOf($codeDigest));
    }

    /** @phpstan-assert-if-false !=null $this->code_digest */
    private function isExportCodeUnavailable(): bool
    {
        return $this->code_digest === null || ! $this->isLive() || $this->status !== ProjectExportAttemptStatus::Waiting;
    }

    private function isExportConfirmationUnavailable(): bool
    {
        return ! $this->isLive() || $this->status !== ProjectExportAttemptStatus::Reported;
    }

    /**
     * Every request to add a folder whose ten minutes have passed, so nothing of its code stays behind.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->acrossActors()->expiredAt(CarbonImmutable::now());
    }
}
