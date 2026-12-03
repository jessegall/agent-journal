<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Events\EnvironmentOpened;
use App\Projects\Exceptions\InvitationUnusable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @property string $id
 * @property string $project_id
 * @property string $label
 * @property-read ProjectWorkspace $installation_workspace
 * @property CarbonImmutable|null $created_at
 *
 * @mixin \Eloquent
 */
final class Environment extends JournalModel implements ProjectOwned, ReadableModel
{
    use BoundedReads;
    use Linkable;
    use ProjectMembership;

    /**
     * The label of the environment a new project starts with.
     */
    public const string DEFAULT_LABEL = 'Main';

    /**
     * The most environments one project lists.
     */
    public const int LISTED_LIMIT = 100;

    public const ?string UPDATED_AT = null;

    protected $table = 'project_environments';

    // ----------[ Constructors ]----------

    /**
     * The environment a new project starts with.
     */
    public static function createForDefault(Project $project): self
    {
        return self::create($project, self::DEFAULT_LABEL);
    }

    /**
     * A new environment of the project under a label no other environment of it has.
     */
    public static function create(Project $project, string $label): self
    {
        $environment = new self();
        $environment->project_id = $project->id;
        $environment->label = $label;
        $environment->saveAndAssert();
        $environment->raise(new EnvironmentOpened($environment->id, $project->id, CarbonImmutable::now()));

        return $environment;
    }

    // ----------[ Accessors ]----------

    /**
     * Working directly in the installation's configured source for this environment, the source named by its id.
     *
     * @return Attribute<ProjectWorkspace, never>
     */
    protected function installationWorkspace(): Attribute
    {
        return Accessor::get(fn () => new ProjectWorkspace(
            $this->project_id,
            $this->id,
            ProjectSourceType::Installation,
            $this->id,
            WorkspaceMode::Direct,
        ));
    }

    // ----------[ Queries ]----------

    /**
     * The environment the project started with.
     */
    public static function findDefaultOf(string $projectId): self
    {
        return self::query()->inProject($projectId)->labelled(self::DEFAULT_LABEL)->firstOrFail();
    }

    /**
     * The environment of this id in this project, locked until the transaction ends; one that is gone, or of another
     * project, makes the line unusable.
     *
     * @throws InvitationUnusable
     */
    public static function findLockedOfProjectForLine(string $id, string $projectId): self
    {
        return self::query()
            ->whereKey($id)
            ->ofProject($projectId)
            ->lockForUpdate()
            ->firstOr(InvitationUnusable::throwing()->forInvitationCode());
    }

    /**
     * The environment of this id in this project.
     */
    public static function findForProjectById(string $projectId, string $id): self
    {
        return self::query()->whereKey($id)->ofProject($projectId)->firstOrFail();
    }

    /**
     * The environments of these projects, by label, in one read.
     *
     * @param  list<string>  $ids
     * @return list<self>
     */
    public static function findListedOfProjects(array $ids): array
    {
        $environments = self::query()->ofProjects($ids)->inLabelOrder()
            ->limit(self::LISTED_LIMIT * max(count($ids), 1))->get();

        return array_values($environments->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * The environments of the projects.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofProjects(Builder $query, array $ids): void
    {
        $query->whereIn('project_id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function labelled(Builder $query, string $label): void
    {
        $query->where('label', $label);
    }

    /**
     * The environments in the order of their label.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inLabelOrder(Builder $query): void
    {
        $query->orderBy('label');
    }
}
