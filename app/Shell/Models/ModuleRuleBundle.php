<?php

declare(strict_types=1);

namespace App\Shell\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Models\Project;
use App\Records\Contracts\ReadableModel;
use App\Shell\Dtos\RuleBundle;
use App\Shell\Resources\ModuleRuleBundleResource;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $project_id
 * @property string $module
 * @property string $version
 * @property string $digest
 * @property string $approver_type
 * @property string $approver_id
 * @property CarbonImmutable $approved_at
 *
 * @mixin \Eloquent
 */
final class ModuleRuleBundle extends JournalModel implements ProjectOwned, ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRecords;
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

    public static function create(Project $project, RuleBundle $bundle, ActorReference $approver): self
    {
        $approval = new self();
        $approval->setApproval($project, $bundle, $approver);
        $approval->insertIfAbsent();

        return self::findOfBundle($project, $bundle);
    }

    // ----------[ Predicates ]----------

    public function approves(RuleBundle $bundle): bool
    {
        return $this->module === $bundle->module
            && $this->version === $bundle->version
            && $this->digest === $bundle->digest();
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ModuleRuleBundleResource
    {
        return ModuleRuleBundleResource::from($this);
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

    // ----------[ Queries ]----------

    /**
     * The project's approval of this bundle.
     */
    public static function findOfBundle(Project $project, RuleBundle $bundle): self
    {
        return self::query()->inProject($project->id)->ofBundle($bundle)->sole();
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
