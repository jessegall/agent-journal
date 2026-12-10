<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Models;

use App\Agents\Models\ActivityEntry;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ProcessOutput;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\ReaderProof;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Projects\Enums\ProjectSelectionType;
use App\Deprecated\Projects\Events\ProjectCreated;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Projects\Models\Concerns\Api\ProjectRelationApi;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Models\SessionProject;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\RuleBundle;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\EvidenceRead;
use App\Deprecated\Shell\Models\ModuleRuleBundle;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleRevision;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\IdListPage;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use PhpOption\Option;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Projects\Models\HostMachineFolder;
use App\Deprecated\Projects\Models\ProjectWorktree;

/**
 * @property string $id
 * @property string $key
 * @property string $label
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string $folder_name
 * @property-read Collection<int, ActivityEntry> $activityEntries
 * @property-read int|null $activity_entries_count
 * @property-read Collection<int, AgentProject> $agentProjects
 * @property-read int|null $agent_projects_count
 * @property-read Collection<int, Agent> $agents
 * @property-read int|null $agents_count
 * @property-read ProjectFolder $attached_folder
 * @property-read Collection<int, ClassificationRule> $classificationRules
 * @property-read int|null $classification_rules_count
 * @property-read string $container_folder
 * @property-read Collection<int, EvidencePermit> $evidencePermits
 * @property-read int|null $evidence_permits_count
 * @property-read Collection<int, EvidenceRead> $evidenceReads
 * @property-read int|null $evidence_reads_count
 * @property-read Collection<int, ProjectFolder> $folders
 * @property-read int|null $folders_count
 * @property-read Collection<int, HostMachineFolder> $hostMachineFolders
 * @property-read int|null $host_machine_folders_count
 * @property-read HostMachineFolder|null $linkedFolder
 * @property-read Collection<int, ModuleRuleBundle> $moduleRuleBundles
 * @property-read int|null $module_rule_bundles_count
 * @property-read Collection<int, OutputAssessment> $outputAssessments
 * @property-read int|null $output_assessments_count
 * @property-read Collection<int, ProcessOutput> $processOutputs
 * @property-read int|null $process_outputs_count
 * @property-read Collection<int, ProcessRun> $processRuns
 * @property-read int|null $process_runs_count
 * @property-read Collection<int, Link> $projectLinks
 * @property-read int|null $project_links_count
 * @property-read Collection<int, ReaderProof> $readerProofs
 * @property-read int|null $reader_proofs_count
 * @property-read Collection<int, ReaderRevision> $readerRevisions
 * @property-read int|null $reader_revisions_count
 * @property-read Option<ProjectFolder> $ready_folder
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ProjectWorktree> $removingWorktrees
 * @property-read int|null $removing_worktrees_count
 * @property-read Collection<int, ResultReceipt> $resultReceipts
 * @property-read int|null $result_receipts_count
 * @property-read Collection<int, ProjectWorktree> $retainedWorktrees
 * @property-read int|null $retained_worktrees_count
 * @property-read Collection<int, RuleProposal> $ruleProposals
 * @property-read int|null $rule_proposals_count
 * @property-read Collection<int, RuleRevision> $ruleRevisions
 * @property-read int|null $rule_revisions_count
 * @property-read Collection<int, SessionProject> $sessionProjects
 * @property-read int|null $session_projects_count
 * @property-read Collection<int, Share> $shares
 * @property-read int|null $shares_count
 * @property-read Collection<int, ShellCommandClassification> $shellCommandClassifications
 * @property-read int|null $shell_command_classifications_count
 * @property-read Collection<int, ShellRequest> $shellRequests
 * @property-read int|null $shell_requests_count
 * @property-read Collection<int, ProjectWorktree> $worktrees
 * @property-read int|null $worktrees_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class Project extends JournalModel implements RootModel
{
    use Linkable;
    use ProjectRelationApi;

    /**
     * The folder every project is mounted under in an agent's container.
     */
    private const string PROJECTS_FOLDER = '/projects';

    /**
     * The most projects linked from other machines that one read lists.
     */
    public const int LINKED_FOLDER_LIMIT = 100;

    /**
     * The folder names under /projects no project takes: where a start with no project works.
     */
    private const array RESERVED_FOLDER_NAMES = ['scratch'];

    /**
     * The folder name of a project whose label has no letter or digit to name it by.
     */
    private const string UNNAMED_FOLDER_NAME = 'project';

    // ----------[ Constructors ]----------

    /**
     * A project of the key and label; its folder is named after the label, with the end of its id added when another
     * project's folder already has that name or the name is reserved.
     */
    public static function create(string $key, string $label, bool $isFolderNameTaken): self
    {
        $project = new self();
        $project->key = $key;
        $project->label = $label;
        $project->folder_name = self::freeFolderName($label, $project->getKey(), $isFolderNameTaken);
        $project->saveAndAssert();
        $project->raise(new ProjectCreated($project->id, CarbonImmutable::now()));

        return $project;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this is the journal's own project rather than a connected one.
     */
    public function isLocal(): bool
    {
        return $this->key === self::localKey();
    }

    // ----------[ Getters ]----------

    /**
     * The project's classification of the rule; none before the rule was first approved here.
     *
     * @return Option<ClassificationRule>
     */
    public function classificationOf(ShellRule $rule): Option
    {
        $classification = $this->classificationRules()->ofRule($rule->scope, $rule->id)->first();

        return Option::fromValue($classification);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectResource
    {
        return ProjectResource::from($this);
    }

    /**
     * The project's approval of the bundle; none before the owner approved it here.
     *
     * @return Option<ModuleRuleBundle>
     */
    public function approvalOf(RuleBundle $bundle): Option
    {
        $approval = $this->moduleRuleBundles->first(static fn (ModuleRuleBundle $held) => $held->approves($bundle));

        return Option::fromValue($approval);
    }

    /**
     * The project's worktree of this id, none when the project has no such worktree.
     *
     * @return Option<ProjectWorktree>
     */
    public function worktreeOf(string $treeId): Option
    {
        $found = $this->worktrees()->find($treeId);

        return Option::fromValue($found);
    }

    /**
     * One page of the project's worktrees as its page lists them: newest first, with their agents.
     *
     * @return LengthAwarePaginator<int, ProjectWorktree>
     */
    public function worktreePage(int $number, int $size): LengthAwarePaginator
    {
        return $this->worktrees()->listedNewestFirst()->paginate($size, ['*'], 'page', $number);
    }

    // ----------[ Accessors ]----------

    /**
     * The project's folder; refused when the project has none.
     *
     * @return Attribute<ProjectFolder, never>
     */
    protected function attachedFolder(): Attribute
    {
        return Accessor::get(fn () => $this->attachedFolderOption()->getOrThrow(
            ModelMissing::for(ProjectFolder::class, $this->id),
        ));
    }

    /**
     * The project's folder when it is ready for work; none while it is not.
     *
     * @return Attribute<Option<ProjectFolder>, never>
     */
    protected function readyFolder(): Attribute
    {
        return Accessor::get(fn () => $this->attachedFolderOption()->filter(self::isReadyFolder(...)));
    }

    /**
     * The folder the project is mounted at in a start's container, named once when it was made.
     *
     * @return Attribute<string, never>
     */
    protected function containerFolder(): Attribute
    {
        return Accessor::get(fn () => self::mountedAt($this->folder_name));
    }

    // ----------[ Relations ]----------

    /**
     * The folder on another machine the project was linked from, while it stays linked, whoever linked it.
     *
     * @return HasOne<HostMachineFolder, $this>
     */
    public function linkedFolder(): HasOne
    {
        return $this->hasOne(HostMachineFolder::class)->acrossActors()->linked();
    }

    /**
     * @return HasMany<HostMachineFolder, $this>
     */
    public function hostMachineFolders(): HasMany
    {
        return $this->hasMany(HostMachineFolder::class, 'project_id');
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
    private static function freeFolderName(string $label, string $id, bool $isFolderNameTaken): string
    {
        $name = self::resolveFolderName($label);

        $isTaken = $isFolderNameTaken || self::isReservedFolderName($name);

        if ($isTaken) {
            return $name.'-'.strtolower(substr($id, -6));
        }

        return $name;
    }

    public static function localKey(): string
    {
        return Container::getInstance()->make('config')->string('journal.processes.project_key');
    }

    // ----------[ Queries ]----------

    /**
     * The folder name a project of the label asks for, before it is made free of other projects' names.
     */
    public static function resolveFolderName(string $label): string
    {
        $slug = Str::slug($label);

        if ($slug === '') {
            return self::UNNAMED_FOLDER_NAME;
        }

        return $slug;
    }

    // ----------[ Scopes ]----------

    /**
     * The projects on one page after its cursor, in id order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function catalogueIdPage(Builder $query, IdListPage $page): void
    {
        $query->inIdOrder()->onIdPage($page);
    }

    /**
     * The projects holding a worktree waiting to be removed, at most one sweep's worth.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function holdingRemovingWorktrees(Builder $query): void
    {
        $query->whereHas('removingWorktrees')->limit(ProjectWorktree::REMOVAL_SWEEP_LIMIT);
    }

    /**
     * The projects linked from a folder on another machine, newest first, at most the linked folder limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function havingLinkedFolder(Builder $query): void
    {
        $query->has('linkedFolder')->latest()->limit(self::LINKED_FOLDER_LIMIT);
    }

    /**
     * The project whose linked folder's key has the digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function holdingLinkedFolderKey(Builder $query, string $digest): void
    {
        $query->whereHas('linkedFolder', static fn (Builder $folder) => $folder->withKeyDigest($digest));
    }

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
     * The projects a browser may choose: every one whose folder was not removed, in the order of their label.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listed(Builder $query): void
    {
        $query->withoutRemovedFolder()->inLabelOrder();
    }

    /**
     * The project of the key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withKey(Builder $query, string $key): void
    {
        $query->where('key', $key);
    }

    /**
     * The project a selection names, given by its key; the local project when it names every project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function selectedBy(Builder $query, string $selectionKey): void
    {
        $selection = ProjectSelection::fromKey($selectionKey);

        if ($selection->type === ProjectSelectionType::All) {
            $query->where('key', self::localKey());

            return;
        }

        $query->whereKey($selection->projectId());
    }

    /**
     * The project mounted under the folder name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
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
    protected function afterId(Builder $query, string|null $id = null): void
    {
        $query->when($id !== null, fn (Builder $after) => $after->where('id', '>', $id));
    }

    /**
     * The activity entries of the record.
     *
     * @return HasMany<ActivityEntry, $this>
     */
    public function activityEntries(): HasMany
    {
        return $this->hasMany(ActivityEntry::class, 'project_id');
    }

    /**
     * The agent projects of the record.
     *
     * @return HasMany<AgentProject, $this>
     */
    public function agentProjects(): HasMany
    {
        return $this->hasMany(AgentProject::class, 'project_id');
    }

    /**
     * The agents of the record.
     *
     * @return HasMany<Agent, $this>
     */
    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class, 'project_id');
    }

    /**
     * The classification rules of the record.
     *
     * @return HasMany<ClassificationRule, $this>
     */
    public function classificationRules(): HasMany
    {
        return $this->hasMany(ClassificationRule::class, 'project_id');
    }

    /**
     * The evidence permits of the record.
     *
     * @return HasMany<EvidencePermit, $this>
     */
    public function evidencePermits(): HasMany
    {
        return $this->hasMany(EvidencePermit::class, 'project_id');
    }

    /**
     * The evidence reads of the record.
     *
     * @return HasMany<EvidenceRead, $this>
     */
    public function evidenceReads(): HasMany
    {
        return $this->hasMany(EvidenceRead::class, 'project_id');
    }

    /**
     * The folders of the record.
     *
     * @return HasMany<ProjectFolder, $this>
     */
    public function folders(): HasMany
    {
        return $this->hasMany(ProjectFolder::class, 'project_id');
    }

    /**
     * The module rule bundles of the record.
     *
     * @return HasMany<ModuleRuleBundle, $this>
     */
    public function moduleRuleBundles(): HasMany
    {
        return $this->hasMany(ModuleRuleBundle::class, 'project_id');
    }

    /**
     * The output assessments of the record.
     *
     * @return HasMany<OutputAssessment, $this>
     */
    public function outputAssessments(): HasMany
    {
        return $this->hasMany(OutputAssessment::class, 'project_id');
    }

    /**
     * The process outputs of the record.
     *
     * @return HasMany<ProcessOutput, $this>
     */
    public function processOutputs(): HasMany
    {
        return $this->hasMany(ProcessOutput::class, 'project_id');
    }

    /**
     * The process runs of the record.
     *
     * @return HasMany<ProcessRun, $this>
     */
    public function processRuns(): HasMany
    {
        return $this->hasMany(ProcessRun::class, 'project_id');
    }

    /**
     * The reader proofs of the record.
     *
     * @return HasMany<ReaderProof, $this>
     */
    public function readerProofs(): HasMany
    {
        return $this->hasMany(ReaderProof::class, 'project_id');
    }

    /**
     * The reader revisions of the record.
     *
     * @return HasMany<ReaderRevision, $this>
     */
    public function readerRevisions(): HasMany
    {
        return $this->hasMany(ReaderRevision::class, 'project_id');
    }

    /**
     * The result receipts of the record.
     *
     * @return HasMany<ResultReceipt, $this>
     */
    public function resultReceipts(): HasMany
    {
        return $this->hasMany(ResultReceipt::class, 'project_id');
    }

    /**
     * The rule proposals of the record.
     *
     * @return HasMany<RuleProposal, $this>
     */
    public function ruleProposals(): HasMany
    {
        return $this->hasMany(RuleProposal::class, 'project_id');
    }

    /**
     * The rule revisions of the record.
     *
     * @return HasMany<RuleRevision, $this>
     */
    public function ruleRevisions(): HasMany
    {
        return $this->hasMany(RuleRevision::class, 'project_id');
    }

    /**
     * The session projects of the record.
     *
     * @return HasMany<SessionProject, $this>
     */
    public function sessionProjects(): HasMany
    {
        return $this->hasMany(SessionProject::class, 'project_id');
    }

    /**
     * The shares of the record.
     *
     * @return HasMany<Share, $this>
     */
    public function shares(): HasMany
    {
        return $this->hasMany(Share::class, 'project_id');
    }

    /**
     * The shell command classifications of the record.
     *
     * @return HasMany<ShellCommandClassification, $this>
     */
    public function shellCommandClassifications(): HasMany
    {
        return $this->hasMany(ShellCommandClassification::class, 'project_id');
    }

    /**
     * The shell requests of the record.
     *
     * @return HasMany<ShellRequest, $this>
     */
    public function shellRequests(): HasMany
    {
        return $this->hasMany(ShellRequest::class, 'project_id');
    }

    /**
     * The worktrees of the record.
     *
     * @return HasMany<ProjectWorktree, $this>
     */
    public function worktrees(): HasMany
    {
        return $this->hasMany(ProjectWorktree::class, 'project_id');
    }

    /**
     * The project's worktrees that are not removed.
     *
     * @return HasMany<ProjectWorktree, $this>
     */
    public function retainedWorktrees(): HasMany
    {
        return $this->hasMany(ProjectWorktree::class, 'project_id')->retained();
    }

    /**
     * The project's worktrees waiting to be removed, oldest first, at most one sweep's worth.
     *
     * @return HasMany<ProjectWorktree, $this>
     */
    public function removingWorktrees(): HasMany
    {
        return $this->hasMany(ProjectWorktree::class, 'project_id')->removingBatch();
    }

    /**
     * The project links of the record.
     *
     * @return HasMany<Link, $this>
     */
    public function projectLinks(): HasMany
    {
        return $this->hasMany(Link::class, 'project_id');
    }

    private static function isReservedFolderName(string $name): bool
    {
        return in_array($name, self::RESERVED_FOLDER_NAMES, true);
    }

    /**
     * The project's folder, its folders loaded first; none when it has none.
     *
     * @return Option<ProjectFolder>
     */
    private function attachedFolderOption(): Option
    {
        $this->loadMissing('folders');

        return Option::fromValue($this->folders->first());
    }

    private static function isReadyFolder(ProjectFolder $folder): bool
    {
        return $folder->isReady();
    }
}
