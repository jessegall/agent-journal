<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Connections\ProjectCreated;
use App\Exceptions\ModelMissing;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $key
 * @property string $label
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class Project extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    // ----------[ Constructors ]----------

    public static function create(string $key, string $label): self
    {
        $project = new self();
        $project->key = $key;
        $project->label = $label;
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

    // ----------[ Internals ]----------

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
     * Every connected project, by label; an installation connects a handful.
     *
     * @return list<self>
     */
    public static function findListed(): array
    {
        return array_values(
            self::query()->inLabelOrder()->get()->all(),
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
