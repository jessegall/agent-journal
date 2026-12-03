<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Events\ProjectCreated;
use App\Projects\Exceptions\ModelMissing;
use App\Projects\Resources\ProjectResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $key
 * @property string $label
 * @property string $folder_name
 * @property-read string $container_folder
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class Project extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * The folder every project is mounted under in an agent's container.
     */
    private const string PROJECTS_FOLDER = '/projects';

    /**
     * The folder names under /projects no project takes: where a start with no project works.
     */
    private const array RESERVED_FOLDER_NAMES = ['scratch'];

    /**
     * The folder name of a project whose label has no letter or digit to name it by.
     */
    private const string UNNAMED_FOLDER_NAME = 'project';

    // ----------[ Constructors ]----------

    public static function create(string $key, string $label): self
    {
        $project = new self();
        $project->key = $key;
        $project->label = $label;
        $project->folder_name = self::freeFolderName($label, $project->getKey());
        $project->saveAndAssert();
        $project->raise(new ProjectCreated($project->id, CarbonImmutable::now()));

        return $project;
    }

    /**
     * The journal's own project, made under the label the first time it is asked for, as seeding and tests do.
     */
    public static function createForLocal(string $label): self
    {
        return self::findWithKey(self::localKey()) ?? self::create(self::localKey(), $label);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this is the journal's own project rather than a connected one.
     */
    public function isLocal(): bool
    {
        return $this->key === self::localKey();
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectResource
    {
        return ProjectResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The folder the project is mounted at in a start's container, named once when it was made.
     *
     * @return Attribute<string, never>
     */
    protected function containerFolder(): Attribute
    {
        return Accessor::get(fn () => self::mountedAt($this->folder_name));
    }

    // ----------[ Internals ]----------

    private static function mountedAt(string $folderName): string
    {
        return self::PROJECTS_FOLDER.'/'.$folderName;
    }

    /**
     * The label in plain letters, with the end of the id when the scratch folder or another project holds that name;
     * a later new label leaves the name as it is.
     */
    private static function freeFolderName(string $label, string $id): string
    {
        $slug = Str::slug($label);
        $name = $slug === '' ? self::UNNAMED_FOLDER_NAME : $slug;

        if (in_array($name, self::RESERVED_FOLDER_NAMES, true) || self::query()->withFolderName($name)->exists()) {
            return $name.'-'.strtolower(substr($id, -6));
        }

        return $name;
    }

    private static function localKey(): string
    {
        return Container::getInstance()->make('config')->string('journal.processes.project_key');
    }

    // ----------[ Queries ]----------

    /**
     * @throws ModelMissing when there is no project of this id
     */
    public static function findForId(string $id): self
    {
        return self::query()->whereKey($id)->firstOr(ModelMissing::throwing()->for(self::class, $id));
    }

    /**
     * The folder the project of this id is mounted at in a start's container.
     *
     * @throws ModelMissing when there is no project of this id
     */
    public static function resolveContainerFolderOf(string $id): string
    {
        return self::findForId($id)->container_folder;
    }

    /**
     * The project under the key; none before it is made.
     */
    public static function findWithKey(string $key): self|null
    {
        return self::query()->withKey($key)->first();
    }

    public static function findForKey(string $key): self
    {
        return self::query()->withKey($key)->firstOrFail();
    }

    /**
     * The journal's own project, the one its configured key names.
     */
    public static function findLocal(): self
    {
        return self::findForKey(self::localKey());
    }

    /**
     * The journal's own project, none before it is made.
     *
     * @return Option<self>
     */
    public static function findLocalWhenMade(): Option
    {
        return Option::fromValue(self::findWithKey(self::localKey()));
    }

    /**
     * Every connected project, by label, without those whose folder the owner removed; an installation connects a
     * handful.
     *
     * @return list<self>
     */
    public static function findListed(): array
    {
        return array_values(
            self::query()->withoutRemovedFolder()->inLabelOrder()->get()->all(),
        );
    }

    /**
     * A page of the installation owner's projects in id order, after this id: the catalogue every agent may list,
     * whatever its own project.
     *
     * @return list<self>
     */
    public static function findCataloguePage(string|null $afterId, int $limit): array
    {
        return array_values(self::query()->inIdOrder()->afterId($afterId)->limit($limit)->get()->all());
    }

    /**
     * The label of each of these projects, by project id.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public static function resolveLabelsOf(array $ids): array
    {
        return self::query()->whereKey($ids)->limit(max(count($ids), 1))->pluck('label', 'id')->all();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutRemovedFolder(Builder $query): void
    {
        $query->whereNotIn('id', ProjectFolder::query()->removedProjectIds())
            ->whereNotIn('id', HostMachineFolder::query()->acrossActors()->removedProjectIds());
    }

    /**
     * The projects in the order of their label.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inLabelOrder(Builder $query): void
    {
        $query->orderBy('label');
    }

    /**
     * The project of the key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withKey(Builder $query, string $key): void
    {
        $query->where('key', $key);
    }

    /**
     * The project mounted under the folder name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withFolderName(Builder $query, string $folderName): void
    {
        $query->where('folder_name', $folderName);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inIdOrder(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * The projects after this id; all of them when no id is given.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterId(Builder $query, string|null $id): void
    {
        $query->when($id !== null, fn (Builder $after) => $after->where('id', '>', $id));
    }
}
