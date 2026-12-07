<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Agents\Models\ActivityEntry;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Mcp\Concerns\Linkable;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ReaderProof;
use App\Processes\Models\ReaderRevision;
use App\Processes\Models\ResultReceipt;
use App\Projects\Events\ProjectCreated;
use App\Projects\Models\Concerns\Api\ProjectRelationApi;
use App\Projects\Resources\ProjectResource;
use App\Records\Models\Link;
use App\Sessions\Models\SessionProject;
use App\Sharing\Models\Share;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\EvidenceRead;
use App\Shell\Models\ModuleRuleBundle;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleRevision;
use App\Shell\Models\ShellCommandClassification;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Chat\Models\DockEntry;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\LibraryEntry;
use Domain\Documents\Models\Report;
use Domain\Documents\Models\TextUpload;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Questions\Models\Question;
use Domain\Rules\Models\Rule;
use Domain\Sequences\Models\Sequence;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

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
final class Project extends JournalModel implements RootModel
{
    use Linkable;
    use ProjectRelationApi;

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

    public static function localKey(): string
    {
        return Container::getInstance()->make('config')->string('journal.processes.project_key');
    }

    // ----------[ Scopes ]----------

    /**
     * The projects linked from a folder on another machine.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withLinkedFolder(Builder $query): void
    {
        $query->has('linkedFolder')->latest();
    }

    /**
     * The project whose linked folder's key has the digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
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
     * The dock entries of the record.
     *
     * @return HasMany<DockEntry, $this>
     */
    public function dockEntries(): HasMany
    {
        return $this->hasMany(DockEntry::class, 'project_id');
    }

    /**
     * The documents of the record.
     *
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'project_id');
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
     * The library entries of the record.
     *
     * @return HasMany<LibraryEntry, $this>
     */
    public function libraryEntries(): HasMany
    {
        return $this->hasMany(LibraryEntry::class, 'project_id');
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
     * The phases of the record.
     *
     * @return HasMany<Phase, $this>
     */
    public function phases(): HasMany
    {
        return $this->hasMany(Phase::class, 'project_id');
    }

    /**
     * The plans of the record.
     *
     * @return HasMany<Plan, $this>
     */
    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class, 'project_id');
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
     * The questions of the record.
     *
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'project_id');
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
     * The reports of the record.
     *
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'project_id');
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
     * The rules of the record.
     *
     * @return HasMany<Rule, $this>
     */
    public function rules(): HasMany
    {
        return $this->hasMany(Rule::class, 'project_id');
    }

    /**
     * The sequences of the record.
     *
     * @return HasMany<Sequence, $this>
     */
    public function sequences(): HasMany
    {
        return $this->hasMany(Sequence::class, 'project_id');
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
     * The tasks of the record.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'project_id');
    }

    /**
     * The text uploads of the record.
     *
     * @return HasMany<TextUpload, $this>
     */
    public function textUploads(): HasMany
    {
        return $this->hasMany(TextUpload::class, 'project_id');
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
     * The project links of the record.
     *
     * @return HasMany<Link, $this>
     */
    public function projectLinks(): HasMany
    {
        return $this->hasMany(Link::class, 'project_id');
    }
}
