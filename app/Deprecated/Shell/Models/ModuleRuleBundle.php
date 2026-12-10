<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Concerns\HasApprover;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Dtos\RuleBundle;
use App\Deprecated\Shell\Resources\ModuleRuleBundleResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $project_id
 * @property string $module
 * @property string $version
 * @property string $digest
 * @property string $approver_type
 * @property string $approver_id
 * @property CarbonImmutable $approved_at
 * @property-read ActorReference $approver
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ModuleRuleBundle extends JournalModel implements ProjectOwned, RootModel
{
    use HasApprover;
    use Linkable;
    use ProjectMembership;

    public const string CREATED_AT = 'approved_at';

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Approves the bundle for the project. The caller has asked that the project has no approval of it yet.
     */
    public static function create(Project $project, RuleBundle $bundle, ActorReference $approver): self
    {
        $approval = new self();
        $approval->setApproval($project, $bundle, $approver);
        $approval->saveAndAssert();

        return $approval;
    }

    // ----------[ Predicates ]----------

    public function approves(RuleBundle $bundle): bool
    {
        return $this->module === $bundle->module
            && $this->version === $bundle->version
            && $this->digest === $bundle->digest();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ModuleRuleBundleResource
    {
        return ModuleRuleBundleResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Internals ]----------

    private function setApproval(Project $project, RuleBundle $bundle, ActorReference $approver): void
    {
        $this->project_id = $project->id;
        $this->module = $bundle->module;
        $this->version = $bundle->version;
        $this->digest = $bundle->digest();
        $this->approver_type = $approver->type;
        $this->approver_id = $approver->id;
    }

    // ----------[ Scopes ]----------

    /**
     * The approval of exactly this bundle: its module, version and digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofBundle(Builder $query, RuleBundle $bundle): void
    {
        $query->where('module', $bundle->module)
            ->where('version', $bundle->version)
            ->where('digest', $bundle->digest());
    }
}
