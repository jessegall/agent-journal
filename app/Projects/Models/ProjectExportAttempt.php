<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Enums\FolderReportStatus;
use App\Projects\Enums\ProjectExportAttemptStatus;
use App\Projects\Events\ProjectExportAttemptChanged;
use App\Projects\Exceptions\FolderReportRefused;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Resources\ProjectExportAttemptResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The owner's request to add a folder by its one-line script: it waits for the script to report the folder's real
 * path with its one-time code, of which only a digest is kept, then for the owner to confirm that path.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $code_digest
 * @property string|null $report_status_digest
 * @property ProjectExportAttemptStatus $status
 * @property string|null $folder_name
 * @property string|null $reported_path
 * @property string|null $export_id
 * @property string|null $host_machine_name
 * @property string|null $folder_key_digest
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
final class ProjectExportAttempt extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;

    /**
     * How long the script may take to report, and then the owner to confirm what it reported.
     */
    public const int MINUTE_LIMIT = 10;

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
    public static function create(ActorReference $actor, string $codeDigest, string|null $folderName): self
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
    public function recordPath(string $path, string|null $hostMachineName, string|null $folderKeyDigest): void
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectExportAttemptResource
    {
        return ProjectExportAttemptResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * @phpstan-assert string $this->code_digest
     */
    private function assertCanReport(): void
    {
        if ($this->code_digest === null || ! $this->isLive() || $this->status !== ProjectExportAttemptStatus::Waiting) {
            throw FolderReportRefused::codeUnknown();
        }
    }

    /**
     * @throws ProjectFolderRefused when the request ended or its script reported nothing yet
     */
    public function assertReported(): void
    {
        if (! $this->isLive() || $this->status !== ProjectExportAttemptStatus::Reported) {
            throw ProjectFolderRefused::attemptEnded();
        }
    }

    // ----------[ Internals ]----------

    private function setReport(string $path, string|null $hostMachineName, string|null $folderKeyDigest): void
    {
        $this->report_status_digest = self::reportStatusDigest($this->code_digest);
        $this->code_digest = null;
        $this->reported_path = $path;
        $this->host_machine_name = $hostMachineName;
        $this->folder_key_digest = $folderKeyDigest;
        $this->status = ProjectExportAttemptStatus::Reported;
        $this->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTE_LIMIT);
    }

    private function prepare(ActorReference $actor, string $codeDigest, string|null $folderName): void
    {
        $this->belongTo($actor);
        $this->code_digest = $codeDigest;
        $this->status = ProjectExportAttemptStatus::Waiting;
        $this->folder_name = $folderName;
        $this->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTE_LIMIT);
    }

    // ----------[ Queries ]----------

    /**
     * The waiting request whose one-time code has this digest, whoever made it, locked for its report.
     */
    public static function findWaitingByDigest(string $codeDigest): self|null
    {
        return self::query()->acrossActors()
            ->waitingOn($codeDigest)
            ->lockForUpdate()
            ->first();
    }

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
    #[Scope]
    protected function waitingOn(Builder $query, string $codeDigest): void
    {
        $query->where('code_digest', $codeDigest)->where('status', ProjectExportAttemptStatus::Waiting);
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
     * Whether a live request waits on the code of this digest, so its folder script may be served.
     */
    public static function isWaitingFor(string $codeDigest): bool
    {
        $attempt = self::query()->acrossActors()
            ->waitingOn($codeDigest)
            ->first();

        return $attempt !== null && $attempt->isLive();
    }

    public static function resolveFolderReportStatus(string $codeDigest): FolderReportStatus
    {
        $attempt = self::query()->acrossActors()
            ->reportedWith(self::reportStatusDigest($codeDigest))
            ->first();

        return $attempt?->reportStatus() ?? FolderReportStatus::Unavailable;
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reportedWith(Builder $query, string $digest): void
    {
        $query->where('report_status_digest', $digest);
    }

    private function reportStatus(): FolderReportStatus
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

    private static function reportStatusDigest(string $codeDigest): string
    {
        return hash('sha256', 'folder-report-status:'.$codeDigest);
    }

    /**
     * The acting owner's request with this id, when it belongs to that owner.
     */
    public static function findOfActor(string $attemptId): self|null
    {
        return self::query()->whereKey($attemptId)->first();
    }

    /**
     * The acting owner's request, locked for a change.
     */
    public static function findLockedOfActor(string $attemptId): self|null
    {
        return self::query()->whereKey($attemptId)->lockForUpdate()->first();
    }

    /**
     * The acting owner's newest request that still waits, which the Projects page shows.
     */
    public static function findLiveOfActor(): self|null
    {
        $newest = self::query()->newestFirst()->first();

        if ($newest !== null && $newest->isLive()) {
            return $newest;
        }

        return null;
    }

    /**
     * The acting owner's requests that still wait, which a new request replaces.
     *
     * @return list<self>
     */
    public static function findOpenOfActor(): array
    {
        $open = self::query()->open()->lockForUpdate()->limit(50)->get();

        return array_values($open->all());
    }
}
