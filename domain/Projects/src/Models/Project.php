<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectRelationApi;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * A codebase the journal works in: its name and the folder it lives in on the host. The root of the Projects domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $folder
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProjectLink|null $link
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> linkWaitingOnDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedByKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> listable()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('projects')]
final class Project extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;
    use ProjectRelationApi;

    protected const string WORDS_COLUMN = 'name';

    private const int NAME_MAX_LENGTH = 120;

    private const string READER_FOLDER = 'Folder';

    private const string READER_LINK_LINE = 'Run in your folder';

    private const string READER_LINKED_FOLDER = 'Linked folder';

    // ----------[ Constructors ]----------

    /**
     * A new project with the next project number.
     */
    public static function create(Actor $actor, CreateProjectData $data): self
    {
        $label = trim($data->name);
        self::assertValidName($label);

        $project = new self();
        $project->actor_id = $actor->getKey();
        $project->number = NumberAllocator::of(self::class)->next();
        $project->name = $label;
        $project->folder = $data->folder;
        $project->save();
        $project->raise(new ProjectCreated($project->id, $project->number));

        $project->awaitFirstLink();

        return $project;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the project by the given values and raises its update event.
     */
    public function updateWith(UpdateProjectData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->folder instanceof Optional) {
            $this->folder = $data->folder;
        }

        $this->save();
        $this->raise(new ProjectUpdated($this->id, $this->number));
    }

    /**
     * Gives the project a link waiting on a new one-time code, or makes the link it has wait on one again.
     */
    public function issueLinkCode(): void
    {
        $link = $this->link()->first();

        if ($link === null) {
            $this->createLink();

            return;
        }

        $link->waitOnNewCode($this);
    }

    /**
     * Links the project to the folder its link script reported.
     */
    public function linkFolder(UpdateProjectLinkData $data): void
    {
        $this->assertHasLink();
        $link = $this->link()->firstOrFail();
        $link->updateWith($this, $data);

        if ($this->folder === '') {
            $this->adoptFolder($data->folder);
        }
    }

    /**
     * Takes the folder of the project's first link and its name from the folder's own, for a project made without a
     * folder, such as by the setup.
     */
    private function adoptFolder(string $folder): void
    {
        $this->folder = $folder;
        $this->name = basename($folder);
        $this->save();
        $this->raise(new ProjectUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ProjectDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the project's folder is linked.
     */
    public function isLinked(): bool
    {
        return $this->linkStatus()->filter(self::isLinkedStatus(...))->isDefined();
    }

    // ----------[ Getters ]----------

    public function asResource(): ProjectResource
    {
        return ProjectResource::from($this);
    }

    /**
     * The project with its folder, and the line that links a folder of the user's machine while its link waits, or the
     * folder it is linked to.
     */
    public function toRecordReader(): RecordReaderData
    {
        $line = $this->linkCommand();
        $linkedFolder = $this->linkedFolder();

        $reader = RecordReaderData::titled($this->name)
            ->withMeta("Project {$this->number}")
            ->withField(self::READER_FOLDER, $this->folder)
            ->withFieldWhenSet(self::READER_LINK_LINE, $line)
            ->withFieldWhenSet(self::READER_LINKED_FOLDER, $linkedFolder);

        foreach ($this->linkStatus() as $status) {
            $reader = $reader->withState($status->label(), $status->tone());
        }

        return $reader;
    }

    /**
     * The line the user runs in a folder to link it; none once no code waits.
     *
     * @return Option<string>
     */
    public function linkCommandLine(): Option
    {
        return $this->linkCommand();
    }

    /**
     * When the waiting link code stops working, as an ISO 8601 time; none once no code waits.
     *
     * @return Option<string>
     */
    public function linkCodeExpiry(): Option
    {
        return $this->currentLink()->filter(self::isWaiting(...))->map(self::expiryOf(...));
    }

    /**
     * The project's link, when it has one.
     *
     * @return Option<ProjectLink>
     */
    public function currentLink(): Option
    {
        return $this->link()->option();
    }

    /**
     * The project as an item of the projects list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('projects.show', $this->id);

        $item = ListPageItemData::of($this->id, $this->name, Icon::Project, $href)->withLine($this->folder);

        foreach ($this->linkStatus() as $status) {
            $item = $status->markOn($item);
        }

        return $item;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a folder for a project that never made a link line.
     */
    private function assertHasLink(): void
    {
        if (! $this->link()->exists()) {
            throw ProjectRefused::linkCodeRefused();
        }
    }

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $value): void
    {
        RequiredText::assertFits($value, self::NAME_MAX_LENGTH, ProjectRefused::invalidName(...));
    }

    // ----------[ Internals ]----------

    /**
     * The line the user runs in a folder to link it, while the project's link waits on its code.
     *
     * @return Option<string>
     */
    private function linkCommand(): Option
    {
        return $this->currentLink()->flatMap(self::codeOf(...))->map(self::linkCommandFor(...));
    }

    /**
     * Where the project's link stands; none while the project has no link.
     *
     * @return Option<ProjectLinkStatus>
     */
    private function linkStatus(): Option
    {
        return $this->currentLink()->map(self::statusOf(...));
    }

    /**
     * The status of a link.
     */
    private static function statusOf(ProjectLink $link): ProjectLinkStatus
    {
        return $link->status;
    }

    /**
     * The folder the project is linked to, once it is.
     *
     * @return Option<string>
     */
    private function linkedFolder(): Option
    {
        return $this->currentLink()->flatMap(self::folderOf(...));
    }

    /**
     * Gives a project made without a folder a link code, so its folder can be linked at once.
     */
    private function awaitFirstLink(): void
    {
        if ($this->folder === '') {
            $this->issueLinkCode();
        }
    }

    /**
     * Whether a link status is linked.
     */
    private static function isLinkedStatus(ProjectLinkStatus $status): bool
    {
        return $status === ProjectLinkStatus::Linked;
    }

    /**
     * Whether a link still waits on its code.
     */
    private static function isWaiting(ProjectLink $link): bool
    {
        return $link->isWaitingOnCode();
    }

    /**
     * The time a link's code stops working.
     */
    private static function expiryOf(ProjectLink $link): string
    {
        return $link->code_expires_at->toIso8601String();
    }

    /**
     * The code a link waits on.
     *
     * @return Option<string>
     */
    private static function codeOf(ProjectLink $link): Option
    {
        return $link->oneTimeCode();
    }

    /**
     * The folder a link holds.
     *
     * @return Option<string>
     */
    private static function folderOf(ProjectLink $link): Option
    {
        return $link->folder;
    }

    /**
     * The line the user runs in a folder to link it to the project, with the link's code.
     */
    private static function linkCommandFor(string $code): string
    {
        return 'curl -fsSL "'.route('projects.link-script', $code).'" | sh';
    }

    /**
     * The project's link to a folder on the user's machine, when it has one.
     *
     * @return HasOne<ProjectLink, $this>
     */
    public function link(): HasOne
    {
        return $this->hasOne(ProjectLink::class, 'project_id');
    }

    // ----------[ Queries ]----------

    /**
     * The project whose folder link waits on the one-time code, if one does.
     *
     * @return Option<self>
     */
    public static function findWaitingOnLinkCode(string $code): Option
    {
        return self::query()->linkWaitingOnDigest(ProjectLink::digestOf($code))->option();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the project whose linked folder holds the key of the digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkedByKeyDigest(Builder $query, string $digest): void
    {
        $query->whereHas('link', static function (Builder $link) use ($digest): void {
            $link->where('status', ProjectLinkStatus::Linked)->where('key_digest', $digest);
        });
    }

    /**
     * Keeps the project whose link waits on the code of the digest, while that code has not run out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkWaitingOnDigest(Builder $query, string $digest): void
    {
        $query->whereHas('link', static function (Builder $link) use ($digest): void {
            $link->where('status', ProjectLinkStatus::Waiting)
                ->where('code_digest', $digest)
                ->where('code_expires_at', '>', now());
        });
    }

    /**
     * Orders the projects by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Loads what each project's row shows beside its name: where its link stands.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listable(Builder $query): void
    {
        $query->with('link');
    }
}
