<?php

declare(strict_types=1);

namespace App\Shell\Models;

use App\Actors\ActorReference;
use App\Actors\Concerns\HasApprover;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Processes\Exceptions\RevisionImmutable;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ResultReceipt;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Models\Project;
use App\Records\RecordMetadata;
use App\Shell\Concerns\NamedByRuleScope;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ScriptBinding;
use App\Shell\Data\ShellRule;
use App\Shell\Exceptions\RuleRevisionInvalid;
use App\Shell\Models\Concerns\Api\RuleRevisionRelationApi;
use App\Shell\Resources\RuleRevisionResource;
use App\Shell\Support\Casts\RuleScopeCast;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string $project_id
 * @property string $scope_type
 * @property string $scope_owner
 * @property string $scope_version
 * @property string $rule_id
 * @property int $revision
 * @property string $rule_proposal_revision_id
 * @property ShellRule $payload
 * @property DataCollection<int, ScriptBinding> $script_bindings
 * @property DataCollection<int, ReaderApproval> $reader_approvals
 * @property string $digest
 * @property string $author_type
 * @property string $author_id
 * @property string $approver_type
 * @property string $approver_id
 * @property CarbonImmutable $approved_at
 * @property RuleScope $scope
 * @property-read Collection<int, ClassificationRule> $activeRevisionClassificationRules
 * @property-read int|null $active_revision_classification_rules_count
 * @property-read ActorReference $approver
 * @property-read Collection<int, OutputAssessment> $outputAssessments
 * @property-read int|null $output_assessments_count
 * @property-read Project $project
 * @property-read RuleProposalRevision $proposalRevision
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ResultReceipt> $resultReceipts
 * @property-read int|null $result_receipts_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class RuleRevision extends JournalModel implements ProjectOwned
{
    use HasApprover;
    use Linkable;
    use NamedByRuleScope;
    use ProjectMembership;
    use RuleRevisionRelationApi;

    public const string CREATED_AT = 'approved_at';

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => RuleScopeCast::class,
            'revision' => 'integer',
            'payload' => ShellRule::class,
            'script_bindings' => DataCollection::class.':'.ScriptBinding::class,
            'reader_approvals' => DataCollection::class.':'.ReaderApproval::class,
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $revision) => $revision->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * Writes the approved revision of a proposal's revision as the rule's next revision in its scope.
     *
     * @param  list<ReaderApproval>  $readers  one for a rule with a verification contract, none otherwise
     * @param  list<ScriptBinding>  $scripts
     * @param  int  $revision  the number the rule's next revision in its scope takes
     *
     * @throws RuleRevisionInvalid when the readers do not match the rule's purpose
     */
    public static function create(
        RuleProposalRevision $proposed,
        Project $project,
        ActorReference $approver,
        array $readers,
        array $scripts,
        int $revision,
    ): self {
        $rule = $proposed->payload;
        self::assertReadersFit($rule, $readers);

        $approved = $rule->ownedBy($rule->scope, $revision);

        $ruleRevision = new self();
        $ruleRevision->setApproval($proposed, $project, $approver, $approved, $readers, $scripts);
        $ruleRevision->save();

        return $ruleRevision;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this revision belongs to the classification rule: the same project, owner and rule id.
     */
    public function belongsToRule(ClassificationRule $rule): bool
    {
        return $this->project_id === $rule->project_id
            && $this->scope->isSameOwner($rule->scope)
            && $this->rule_id === $rule->rule_id;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RuleRevisionResource
    {
        return RuleRevisionResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The proposal revision the owner approved.
     *
     * @return BelongsTo<RuleProposalRevision, $this>
     */
    public function proposalRevision(): BelongsTo
    {
        return $this->belongsTo(RuleProposalRevision::class, 'rule_proposal_revision_id');
    }

    /**
     * @return HasMany<ResultReceipt, $this>
     */
    public function resultReceipts(): HasMany
    {
        return $this->hasMany(ResultReceipt::class, 'rule_revision_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * @return HasMany<ClassificationRule, $this>
     */
    public function activeRevisionClassificationRules(): HasMany
    {
        return $this->hasMany(ClassificationRule::class, 'active_revision_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses readers that do not fit the rule: one for a rule with a verification contract, none otherwise.
     *
     * @param  list<ReaderApproval>  $readers
     *
     * @throws RuleRevisionInvalid
     */
    private static function assertReadersFit(ShellRule $rule, array $readers): void
    {
        if (self::hasMissingOrExtraReaders($rule, $readers)) {
            throw RuleRevisionInvalid::readerMissing($rule->id);
        }

        if (self::hasReadersWithoutContract($rule, $readers)) {
            throw RuleRevisionInvalid::readerWithoutContract($rule->id);
        }
    }

    /**
     * Refuses every edit: a revision stays as it was written.
     *
     * @throws RevisionImmutable
     */
    private function assertUnedited(): never
    {
        throw RevisionImmutable::rule($this->id);
    }

    // ----------[ Internals ]----------

    /**
     * @param  list<ReaderApproval>  $readers  one for a rule with a verification contract, none otherwise
     * @param  list<ScriptBinding>  $scripts
     */
    private function setApproval(
        RuleProposalRevision $proposed,
        Project $project,
        ActorReference $approver,
        ShellRule $approved,
        array $readers,
        array $scripts,
    ): void {
        $this->project_id = $project->id;
        $this->scope = $approved->scope;
        $this->rule_id = $approved->id;
        $this->revision = $approved->revision;
        $this->rule_proposal_revision_id = $proposed->id;
        $this->payload = $approved;
        $this->script_bindings = ScriptBinding::collect($scripts, DataCollection::class);
        $this->reader_approvals = ReaderApproval::collect($readers, DataCollection::class);
        $this->digest = $approved->digest();
        $this->author_type = $proposed->author_type;
        $this->author_id = $proposed->author_id;
        $this->approver_type = $approver->type;
        $this->approver_id = $approver->id;
    }

    // ----------[ Scopes ]----------

    /**
     * The rows of the given revision.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRevision(Builder $query, int $revision): void
    {
        $query->where('revision', $revision);
    }

    /**
     * The rows of the given rule proposal revision.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRuleProposalRevision(Builder $query, string $revisionId): void
    {
        $query->where('rule_proposal_revision_id', $revisionId);
    }

    /**
     * The output assessments of the record.
     *
     * @return HasMany<OutputAssessment, $this>
     */
    public function outputAssessments(): HasMany
    {
        return $this->hasMany(OutputAssessment::class, 'rule_revision_id');
    }

    /** @param  array<array-key, mixed>  $readers */
    private static function hasMissingOrExtraReaders(ShellRule $rule, array $readers): bool
    {
        return $rule->hasContract() && count($readers) !== 1;
    }

    /**
     * @param  array<array-key, mixed>  $readers
     *
     * @phpstan-assert-if-true !=array{} $readers
     */
    private static function hasReadersWithoutContract(ShellRule $rule, array $readers): bool
    {
        return ! $rule->hasContract() && $readers !== [];
    }
}
