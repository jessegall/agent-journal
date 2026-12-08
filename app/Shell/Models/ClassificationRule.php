<?php

declare(strict_types=1);

namespace App\Shell\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Models\Project;
use App\Records\RecordMetadata;
use App\Shell\Concerns\NamedByRuleScope;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Events\ClassificationRuleActivated;
use App\Shell\Events\ClassificationRuleRestored;
use App\Shell\Events\ClassificationRuleRetired;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Resources\ClassificationRuleResource;
use App\Shell\Support\Casts\RuleScopeCast;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $project_id
 * @property string $scope_type
 * @property string $scope_owner
 * @property string $scope_version
 * @property string $rule_id
 * @property string $active_revision_id
 * @property int $active_revision
 * @property ClassificationStatus $status
 * @property string $state_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property RuleScope $scope
 * @property-read ShellClassSet $active_classes
 * @property-read RuleRevision $activeRevision
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class ClassificationRule extends JournalModel implements ProjectOwned, RootModel
{
    use Linkable;
    use NamedByRuleScope;
    use ProjectMembership;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => RuleScopeCast::class,
            'active_revision' => 'integer',
            'status' => ClassificationStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new classification rule of the project for a declaration, not yet active and not yet saved; the caller makes it
     * only when the project has none for the declaration.
     */
    public static function create(Project $project, ShellRule $rule): self
    {
        $classification = new self();
        $classification->project_id = $project->id;
        $classification->scope = $rule->scope;
        $classification->rule_id = $rule->id;
        $classification->active_revision = 0;

        return $classification;
    }

    // ----------[ Mutations ]----------

    /**
     * Stops the rule from classifying; its revisions stay recorded and one may be restored.
     *
     * @throws ClassificationRuleRefused
     */
    public function retire(int $expectedRevision, string $reason): void
    {
        $this->assertExpectedRevision($expectedRevision);
        $this->assertActive();

        $this->status = ClassificationStatus::Retired;
        $this->state_reason = $reason;
        $this->saveAndAssert();
        $this->raise(new ClassificationRuleRetired($this->id, $reason));
    }

    /**
     * Makes a newer approved revision the active one.
     *
     * @throws ClassificationRuleRefused
     */
    public function activate(RuleRevision $revision, int $expectedRevision): void
    {
        $this->assertExpectedRevision($expectedRevision);
        $this->assertSameRevision($revision);
        $this->assertNewer($revision);

        $this->point($revision, "Revision {$revision->revision} approved.");
        $this->raise(new ClassificationRuleActivated($this->id));
    }

    /**
     * Makes an earlier approved revision of this rule the active one again.
     *
     * @throws ClassificationRuleRefused
     */
    public function restoreFrom(RuleRevision $restoredRevision, int $expectedRevision): void
    {
        $this->assertExpectedRevision($expectedRevision);
        $this->assertSameRevision($restoredRevision);
        $this->point($restoredRevision, "Revision {$restoredRevision->revision} restored.");
        $this->raise(new ClassificationRuleRestored($this->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ClassificationRuleResource
    {
        return ClassificationRuleResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The command classes the rule's active revision sorts commands into.
     *
     * @return Attribute<ShellClassSet, never>
     */
    protected function activeClasses(): Attribute
    {
        return Accessor::get(fn () => $this->activeRevision->payload->classes);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<RuleRevision, $this>
     */
    public function activeRevision(): BelongsTo
    {
        return $this->belongsTo(RuleRevision::class, 'active_revision_id');
    }

    // ----------[ Asserts ]----------

    /**
     * @throws ClassificationRuleRefused
     */
    public function assertExpectedRevision(int $revision): void
    {
        if ($this->hasChangedActiveRevision($revision)) {
            throw ClassificationRuleRefused::stale($this->rule_id, $revision, $this->active_revision);
        }
    }

    /**
     * Refuses a rule that is not active.
     *
     * @throws ClassificationRuleRefused
     */
    private function assertActive(): void
    {
        if ($this->status !== ClassificationStatus::Active) {
            throw ClassificationRuleRefused::notActive($this->rule_id, $this->status);
        }
    }

    /**
     * Refuses a revision that is not newer than the active one.
     *
     * @throws ClassificationRuleRefused
     */
    private function assertNewer(RuleRevision $revision): void
    {
        if ($this->isRevisionAlreadyActive($revision)) {
            throw ClassificationRuleRefused::notNewer($this->rule_id, $revision->revision, $this->active_revision);
        }
    }

    /**
     * @throws ClassificationRuleRefused
     */
    private function assertSameRevision(RuleRevision $revision): void
    {
        if (! $revision->belongsToRule($this)) {
            throw ClassificationRuleRefused::otherRule($this->rule_id, $revision->rule_id);
        }
    }

    // ----------[ Internals ]----------

    private function point(RuleRevision $revision, string $reason): void
    {
        $this->active_revision_id = $revision->id;
        $this->active_revision = $revision->revision;
        $this->status = ClassificationStatus::Active;
        $this->state_reason = $reason;
        $this->save();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', ClassificationStatus::Active->value);
    }

    /**
     * The rows with their activeRevision loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withActiveRevision(Builder $query): void
    {
        $query->with('activeRevision');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withProject(Builder $query): void
    {
        $query->with('project');
    }

    /**
     * The project the record belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The rule's approved revision with this number.
     *
     * @return HasMany<RuleRevision, Project>
     */
    public function revisionNumbered(int $number): HasMany
    {
        return $this->project->ruleRevisions()->ofRule($this->scope, $this->rule_id)->withRevision($number);
    }

    private function hasChangedActiveRevision(int $revision): bool
    {
        return $revision !== $this->active_revision;
    }

    private function isRevisionAlreadyActive(RuleRevision $revision): bool
    {
        return $revision->revision <= $this->active_revision;
    }
}
