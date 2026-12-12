<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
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
     * What the key is made from beside the link's id, so it never equals a code.
     */
    private const string KEY_PURPOSE = 'key';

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
        $link->save();
        $link->waitOnNewCode($project);

        return $link;
    }

    // ----------[ Mutations ]----------

    /**
     * Waits on a new code, which replaces any code the link waited on and any folder it was linked to, and raises
     * the event for it.
     */
    public function waitOnNewCode(Project $project): void
    {
        $this->status = ProjectLinkStatus::Waiting;
        $this->code_expires_at = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();
        $this->code_digest = Some::create(self::digestOf($this->codeValue()));
        $this->key_digest = None::create();
        $this->save();
        $this->raise(new ProjectLinkCreated($project->id, $project->number));
    }

    /**
     * Links to the folder the script reported, once the code it came with holds, spends the code and raises the event
     * for it.
     */
    public function updateWith(Project $project, UpdateProjectLinkData $data): void
    {
        $this->assertAcceptsCode($data->code);
        $remote = self::remoteOf($data->remote);

        $this->status = ProjectLinkStatus::Linked;
        $this->folder = Some::create($data->folder);
        $this->remote = $remote;
        $this->code_digest = None::create();
        $this->key_digest = $this->key()->map(self::digestOf(...));
        $this->save();
        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    // ----------[ Getters ]----------

    #[Override]
    public function asResource(): ProjectLinkResource
    {
        return ProjectLinkResource::from($this);
    }

    /**
     * The key a linked folder keeps to reach the journal with; none while the link waits.
     *
     * @return Option<string>
     */
    public function key(): Option
    {
        if ($this->status !== ProjectLinkStatus::Linked) {
            return None::create();
        }

        $key = hash_hmac('sha256', "{$this->id}|".self::KEY_PURPOSE, (string) config('app.key'));

        return Some::create($key);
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

    // ----------[ Internals ]----------

    /**
     * The remote the script reported, or none when the folder has none.
     *
     * @return Option<string>
     */
    private static function remoteOf(string|Optional $remote): Option
    {
        if ($remote instanceof Optional) {
            return None::create();
        }

        return Some::create($remote);
    }

    /**
     * Whether the link still waits for its script and its code has not run out.
     */
    public function isWaitingOnCode(): bool
    {
        return $this->status === ProjectLinkStatus::Waiting && $this->code_expires_at->isFuture();
    }
}
