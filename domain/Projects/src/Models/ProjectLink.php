<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectLinkCreated;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Resources\ProjectLinkResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * A project's link to a folder on the user's machine. It waits on a one-time code, made from its id and its time with
 * the application key so the code is never stored, until the link script reports the folder it ran in.
 *
 * @property string $id
 * @property string $project_id
 * @property ProjectLinkStatus $status
 * @property Option<string> $code_digest
 * @property Carbon $code_expires_at
 * @property Option<string> $folder
 * @property Option<string> $remote
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<string> $key_digest
 * @property Option<string> $report_machine
 * @property Option<string> $report_folder
 * @property Option<string> $report_remote
 * @property Option<string> $key_issued_at
 * @property Option<string> $machine
 * @property bool $keeps_files
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_links')]
final class ProjectLink extends ChildModel
{
    use HoldsOneTimeCode;

    private const int CODE_MINUTES = 10;

    /**
     * What the key is made from beside the link's id and its code's time, so it never equals a code.
     */
    private const string KEY_PURPOSE = 'key';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'keeps_files' => false,
    ];

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ProjectLinkStatus::class,
            'code_digest' => OptionCast::class,
            'code_expires_at' => 'datetime',
            'folder' => OptionCast::class,
            'remote' => OptionCast::class,
            'key_digest' => OptionCast::class,
            'machine' => OptionCast::class,
            'keeps_files' => 'boolean',
            'report_machine' => OptionCast::class,
            'report_folder' => OptionCast::class,
            'report_remote' => OptionCast::class,
            'key_issued_at' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, waiting on a new code.
     */
    public static function create(Project $project): self
    {
        $link = new self();

        $link->project_id = $project->id;
        $link->status = ProjectLinkStatus::Waiting;
        $link->code_expires_at = now();
        $link->code_digest = None::create();
        $link->folder = None::create();
        $link->remote = None::create();
        $link->key_digest = None::create();
        $link->report_machine = None::create();
        $link->report_folder = None::create();
        $link->report_remote = None::create();
        $link->key_issued_at = None::create();

        $link->save();

        $link->waitOnNewCode($project);

        return $link;
    }

    // ----------[ Mutations ]----------

    /**
     * Waits on a new code, which replaces any code the link waited on; the folder it is linked to keeps working until
     * another one is confirmed. Raises the event for it.
     */
    public function waitOnNewCode(Project $project): void
    {
        $this->status = ProjectLinkStatus::Waiting;
        $this->code_expires_at = $this->newExpiry();
        $this->code_digest = Some::create(self::digestOf($this->codeValue()));

        $this->save();

        $this->raise(new ProjectLinkCreated($project->id, $project->number));
    }

    /**
     * Keeps the machine and folder the script reported, once the code it came with holds, until the owner confirms them; the
     * code proves this one report. Raises the event for it.
     */
    public function updateWith(Project $project, LinkProjectFolderData $data): void
    {
        $this->assertAcceptsCode($data->code);

        $this->status = ProjectLinkStatus::Reported;
        $this->report_machine = Some::create($data->machine);
        $this->report_folder = Some::create($data->folder);
        $this->report_remote = $data->remote;

        $this->save();

        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    /**
     * Links to the reported folder with a new key, which the script fetches with its code. Raises the event for it.
     */
    public function isShownAs(UpdateProjectLinkData $data): bool
    {
        if ($data->codeExpiresAt instanceof Optional) {
            return true;
        }

        return $data->codeExpiresAt === self::codeEndOf($this);
    }

    /**
     * When the link's code ends, in seconds since the epoch.
     */
    public static function codeEndOf(self $link): int
    {
        return $link->code_expires_at->getTimestamp();
    }

    /**
     * Whether the link is to the folder the storage lies in.
     */
    public function holdsFolderOf(ProjectStorage $storage): bool
    {
        return $this->folder->filter(static fn (string $folder): bool => $folder === $storage->location)->isDefined();
    }

    /**
     * Whether the link only waits on a code that never brought a folder.
     */
    public function isUnused(): bool
    {
        return $this->status->is(ProjectLinkStatus::Waiting) && $this->folder->isEmpty();
    }

    /**
     * When the link's code stops working, as text; none once it waits on no code.
     *
     * @return Option<string>
     */
    public function codeExpiry(): Option
    {
        if (! $this->isWaitingOnCode()) {
            return None::create();
        }

        return new Some($this->code_expires_at->toIso8601String());
    }

    /**
     * Links the reported folder.
     */
    public function confirm(Project $project): void
    {
        $this->assertReported();

        $this->status = ProjectLinkStatus::Linked;
        $this->folder = $this->report_folder;
        $this->machine = $this->report_machine;
        $this->remote = $this->report_remote;
        $this->key_issued_at = Some::create(now()->startOfSecond()->toIso8601String());
        $this->report_machine = None::create();
        $this->report_folder = None::create();
        $this->report_remote = None::create();
        $this->key_digest = $this->key()->map(self::digestOf(...));

        $this->save();

        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    /**
     * Ends the link to its folder and its key, so the link script no longer reaches the journal; the folder and its files stay.
     * Raises the event for it.
     */
    public function unlinkFolder(Project $project): void
    {
        $this->status = ProjectLinkStatus::Waiting;
        $this->folder = None::create();
        $this->remote = None::create();
        $this->machine = None::create();
        $this->key_digest = None::create();
        $this->key_issued_at = None::create();
        $this->keeps_files = false;

        $this->save();

        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    /**
     * Keeps the files on the machine of the link, so agents work there through a program in a terminal and the server asks
     * for no access. Raises the event for it.
     */
    public function keepFiles(Project $project): void
    {
        $this->assertLinked();

        $this->keeps_files = true;

        $this->save();

        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    /**
     * Takes back a link code nobody used, as the project got files of its own elsewhere.
     */
    public function cancelUnused(Project $project): void
    {
        $this->delete();

        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    /**
     * Drops the report and spends its code, so the link is as it was before: its folder and key, or none. Raises the event for
     * it.
     */
    public function cancel(Project $project): void
    {
        $this->assertReported();

        $this->status = $this->folder->isDefined() ? ProjectLinkStatus::Linked : ProjectLinkStatus::Waiting;
        $this->code_digest = None::create();
        $this->report_machine = None::create();
        $this->report_folder = None::create();
        $this->report_remote = None::create();

        $this->save();

        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectLinkResource
    {
        return ProjectLinkResource::from($this);
    }

    /**
     * The key a linked folder keeps to reach the journal with, new for each confirmed folder; none before one is confirmed.
     *
     * @return Option<string>
     */
    public function key(): Option
    {
        return $this->key_issued_at->map($this->keyIssuedAt(...));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a code that is not the one the link waits on, or that ran out.
     */
    public function assertAcceptsCode(string $code): void
    {
        $isRefused = ! $this->isWaitingOnCode() || ! $this->hasDigestOf($code);

        if ($isRefused) {
            throw ProjectRefused::linkCodeRefused();
        }
    }

    /**
     * Refuses a confirmation or a cancel of a link that holds no report.
     */
    private function assertReported(): void
    {
        if ($this->status->isNot(ProjectLinkStatus::Reported)) {
            throw ProjectRefused::nothingReported();
        }
    }

    /**
     * Refuses a link that is not linked to a folder yet.
     */
    public function assertLinked(): void
    {
        if ($this->status->isNot(ProjectLinkStatus::Linked)) {
            throw ProjectRefused::notLinked();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The time the next code runs out, always later than the last one so no two codes or keys of a link are alike.
     */
    private function newExpiry(): Carbon
    {
        $expiry = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();

        if ($this->code_expires_at->greaterThanOrEqualTo($expiry)) {
            return $this->code_expires_at->copy()->addSecond();
        }

        return $expiry;
    }

    /**
     * The key given out at that time.
     */
    private function keyIssuedAt(Carbon|string $issuedAt): string
    {
        $timestamp = Carbon::parse($issuedAt)->getTimestamp();
        $source = "{$this->id}|{$timestamp}|".self::KEY_PURPOSE;

        return hash_hmac('sha256', $source, (string) config('app.key'));
    }

    /**
     * Whether the link still waits for its script and its code has not run out.
     */
    public function isWaitingOnCode(): bool
    {
        return $this->status->is(ProjectLinkStatus::Waiting) && $this->pendingCode()->isOpen();
    }
}
