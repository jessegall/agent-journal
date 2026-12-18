<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\ResetsAttributes;
use App\Engine\Domains\Contracts\Resettable;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectLinkCancelled;
use Domain\Projects\Events\ProjectLinkChatRequested;
use Domain\Projects\Events\ProjectLinkCreated;
use Domain\Projects\Events\ProjectLinkFilesKept;
use Domain\Projects\Events\ProjectLinkFolderUnlinked;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectLinkRelationApi;
use Domain\Projects\Resources\ProjectLinkResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A project's link to a folder on the user's machine. It waits on a one-time code, made from its id and its time with
 * the application key so the code is never stored, until the link script reports the folder it ran in.
 *
 * @property string $id
 * @property string $project_id
 * @property ProjectLinkStatus $status
 * @property-read ClearableOption<string> $code_digest
 * @property-write string|Option<string> $code_digest
 * @property Carbon $code_expires_at
 * @property-read ClearableOption<string> $folder
 * @property-write string|Option<string> $folder
 * @property-read ClearableOption<string> $remote
 * @property-write string|Option<string> $remote
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ClearableOption<string> $key_digest
 * @property-write string|Option<string> $key_digest
 * @property-read ClearableOption<string> $key_issued_at
 * @property-write string|Option<string>|\DateTimeInterface $key_issued_at
 * @property-read ClearableOption<string> $machine
 * @property-write string|Option<string> $machine
 * @property bool $keeps_files
 * @property bool $starts_chat
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_links')]
final class ProjectLink extends ChildModel implements Resettable
{
    use HoldsOneTimeCode;
    use ProjectLinkRelationApi;
    use ResetsAttributes;

    /**
     * The code minutes.
     */
    private const int CODE_MINUTES = 10;

    /**
     * What the key is made from beside the link's id and its code's time, so it never equals a code.
     */
    private const string KEY_PURPOSE = 'key';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'folder' => Option::NONE,
        'key_digest' => Option::NONE,
        'key_issued_at' => Option::NONE,
        'keeps_files' => false,
        'machine' => Option::NONE,
        'remote' => Option::NONE,
        'starts_chat' => false,
        'status' => ProjectLinkStatus::Waiting,
    ];

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ProjectLinkStatus::class,
            'code_digest' => ClearableOption::class,
            'code_expires_at' => 'datetime',
            'folder' => ClearableOption::class,
            'remote' => ClearableOption::class,
            'key_digest' => ClearableOption::class,
            'machine' => ClearableOption::class,
            'keeps_files' => 'boolean',
            'starts_chat' => 'boolean',
            'key_issued_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, waiting on a new code.
     */
    public static function create(Project $project): self
    {
        $link = new self();

        $link->setProject($project);

        $link->code_expires_at = now();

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
        $this->starts_chat = false;
        $this->code_expires_at = $this->newExpiry();
        $this->code_digest = self::digestOf($this->codeValue());

        $this->save();

        $this->raise(new ProjectLinkCreated($project->id, $project->number));
    }

    /**
     * Makes the script of the link's code start a chat in the folder once it linked it.
     */
    public function startChatOnceLinked(Project $project): void
    {
        $this->starts_chat = true;

        $this->save();

        $this->raise(new ProjectLinkChatRequested($project->id, $project->number));
    }

    /**
     * Links the folder the script reported, once the code it came with holds: the user who got the code chose the folder
     * in their terminal. Gives the folder its key and raises the event for it.
     */
    public function updateWith(Project $project, LinkProjectFolderData $data): void
    {
        $this->assertAcceptsCode($data->code);

        $this->status = ProjectLinkStatus::Linked;
        $this->folder = $data->folder;
        $this->machine = $data->machine;
        $this->remote = $data->remote;

        $this->key_issued_at = now()->startOfSecond();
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
        $this->reset();
        $this->save();

        $this->raise(new ProjectLinkFolderUnlinked($project->id, $project->number));
    }

    /**
     * Keeps the files on the machine of the link, so agents work there through a program in a terminal and the server needs
     * no access. Raises the event for it.
     */
    public function keepFiles(Project $project): void
    {
        $this->assertLinked();

        $this->keeps_files = true;

        $this->save();

        $this->raise(new ProjectLinkFilesKept($project->id, $project->number));
    }

    /**
     * Takes back a link code nobody used, as the project got files of its own elsewhere.
     */
    public function cancelUnused(Project $project): void
    {
        $this->delete();

        $this->raise(new ProjectLinkCancelled($project->id, $project->number));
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

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the choice was made on a page that showed this link, the one whose code ends at the time the page showed.
     */
    public function isShownAs(UpdateProjectLinkData $data): bool
    {
        return $data->codeExpiresAt === $this->codeEnd();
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
     * Whether the link still waits for its script and its code has not run out.
     */
    public function isWaitingOnCode(): bool
    {
        return $this->status->is(ProjectLinkStatus::Waiting) && $this->pendingCode()->isOpen();
    }

    // ----------[ Getters ]----------

    /**
     * When the link's code ends, in seconds since the epoch.
     */
    public function codeEnd(): int
    {
        return $this->code_expires_at->getTimestamp();
    }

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

    // ----------[ Asserts ]----------

    /**
     * Refuses a code that is not the one the link waits on, or that ran out.
     */
    public function assertAcceptsCode(string $code): void
    {
        if ($this->isRefused($code)) {
            throw ProjectRefused::linkCodeRefused();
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
     * Whether it is refused.
     */
    private function isRefused(string $code): bool
    {
        return ! $this->isWaitingOnCode() || ! $this->hasDigestOf($code);
    }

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
}
