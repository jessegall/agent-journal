<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Actors\Concerns\HasDefaultInbox;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Actors\Contracts\RecipientActor;
use App\Agents\Concerns\HasProjectColumn;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\DispatchSetting;
use App\Agents\Events\AgentDeleted;
use App\Agents\Events\AgentDispatchChanged;
use App\Agents\Events\AgentProjectsChanged;
use App\Agents\Events\AgentRetired;
use App\Agents\Events\AgentRuntimeAdopted;
use App\Agents\Exceptions\DispatchSettingRefused;
use App\Agents\Policies\AgentPolicy;
use App\Agents\Resources\AgentResource;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Dtos\InboxMembers;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Profiles\Data\ProfileAuthorization;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Dtos\ProjectSelection;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ModelMissing;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Records\Contracts\ReadableModel;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Concerns\OrdersByCreation;
use App\Support\Concerns\OrdersById;
use App\Support\Concerns\ParticipatesInMessages;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectScope;
use App\Support\Reads\Dtos\RelationRead;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @property string $id
 * @property string $name
 * @property string|null $project_id
 * @property string $profile_key
 * @property int $workspace_revision
 * @property string|null $parent_agent_id
 * @property-read int $children_count
 * @property int $project_revision
 * @property-read Collection<int, AgentProject> $projectRecords
 * @property CarbonImmutable|null $retired_at
 * @property CarbonImmutable|null $deleted_at
 * @property string|null $current_session_id
 * @property string|null $default_inbox_id
 * @property-read AgentSession|null $latestSession
 * @property int $runtime_generation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property bool|null $dispatch_override
 * @property bool|null $native_dispatch_override
 * @property-read Project|null $project
 * @property-read Collection<int, InboxMember> $inboxMemberships
 * @property-read int|null $inbox_memberships_count
 *
 * @mixin \Eloquent
 */
#[UsePolicy(AgentPolicy::class)]
final class Agent extends JournalModel implements
    Assignee,
    DefaultInboxHolder,
    EventSource,
    MessageReceiver,
    MessageSender,
    ProjectOwned,
    ReadableModel,
    RecipientActor
{
    use BoundedReads;
    use HasDefaultInbox;
    use HasProjectColumn;
    use Linkable;
    use OrdersByCreation;
    use OrdersById;
    use ParticipatesInMessages;

    /**
     * The most subagents an agent's page lists.
     */
    public const int SUBAGENT_LIST_MAXIMUM = 100;

    private const int PROJECT_LIST_MAXIMUM = 100;

    /**
     * The most agents a removed project moves out at once.
     */
    private const int PROJECT_AGENT_LIMIT = 500;

    /**
     * The most projects of one agent a project's list of agents reads with it.
     */
    private const int PROJECT_RECORD_LIMIT = 50;

    /**
     * The most children of one agent a read lists.
     */
    private const int CHILD_LIMIT = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'retired_at' => 'datetime',
            'deleted_at' => 'datetime',
            'project_revision' => 'integer',
            'workspace_revision' => 'integer',
            'dispatch_override' => 'boolean',
            'native_dispatch_override' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new agent on the profile it uses by default, working in scratch until it is given a folder; its records belong
     * to the project given, as the local project's do, or to none.
     */
    public static function create(string $name, string $profileKey, Project|null $recordProject = null): self
    {
        $agent = new self();
        $agent->name = $name;
        $agent->profile_key = $profileKey;
        $agent->project_id = $recordProject?->id;
        $agent->project_revision = 0;
        $agent->workspace_revision = 0;
        $agent->saveAndAssert();

        return $agent;
    }

    /**
     * A new agent the parent agent starts as its child.
     */
    public static function createForParent(self $parent, string $name, string $profileKey): self
    {
        $agent = new self();
        $agent->name = $name;
        $agent->profile_key = $profileKey;
        $agent->project_revision = 0;
        $agent->workspace_revision = 0;
        $agent->parent_agent_id = $parent->id;
        $agent->saveAndAssert();

        return $agent;
    }

    // ----------[ Mutations ]----------

    /**
     * The agent is deleted at the time given: it leaves every list, while its row, sessions and history stay for the
     * records that name it.
     */
    public function deleteAt(CarbonInterface $deletedAt): void
    {
        $this->deleted_at = CarbonImmutable::instance($deletedAt);
        $this->saveAndAssert();
        $this->raise(new AgentDeleted($this->id));
    }

    /**
     * Works in this set of projects from its next start, as the assignment decided, its records owned by the main one;
     * an empty set leaves it in scratch.
     */
    public function workIn(AgentProjectSetData $projects, string $earlierOwnerKey): void
    {
        $this->project_id = $projects->mainProjectId;
        $this->saveProjectRevision();

        $projectIds = array_map(fn (AgentProjectChoiceData $choice) => $choice->projectId, $projects->projects);
        $this->raise(new AgentProjectsChanged($this->id, $projects->mainProjectId, $projectIds, $earlierOwnerKey));
    }

    /**
     * Makes the session the agent's current runtime under a new generation; every earlier runtime is replaced.
     */
    public function adoptRuntime(AgentSession $session): void
    {
        $this->runtime_generation++;
        $this->current_session_id = $session->id;
        $this->saveAndAssert();
        $this->raise(new AgentRuntimeAdopted($this->id, $session->id, $this->runtime_generation));
    }

    /**
     * The agent is retired for good at the time given; it never starts again.
     */
    public function retireAt(CarbonInterface $retiredAt): void
    {
        $this->retired_at = CarbonImmutable::instance($retiredAt);
        $this->saveAndAssert();
        $this->raise(new AgentRetired($this->id));
    }

    /**
     * The owner sets one dispatch right: setting journal dispatch off also sets native off, so turning it on later never
     * brings native back unasked; native on needs journal dispatch.
     *
     * @throws DispatchSettingRefused
     */
    public function setDispatch(DispatchSetting $setting, bool $isEnabled, ProfileAuthorization $profile): void
    {
        if ($setting === DispatchSetting::Native) {
            $this->assertNativeDispatchAllowed($isEnabled, $profile);
            $this->native_dispatch_override = $isEnabled;
        } else {
            $this->native_dispatch_override = $this->nativeAfterJournalSet($isEnabled, $profile);
            $this->dispatch_override = $isEnabled;
        }

        $this->saveAndAssert();
        $this->raise(new AgentDispatchChanged($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the agent may start its driver's own subagents: only while it may dispatch journal subagents.
     */
    public function canDispatchNative(ProfileAuthorization $profile): bool
    {
        $canDispatchNative = $this->native_dispatch_override ?? $profile->canDispatchNativeSubagents;

        return $this->canDispatch($profile) && $canDispatchNative;
    }

    /**
     * Whether its dispatch is set off, by the owner or by its profile: such an agent starts no other agent. With
     * neither set, its grants alone decide, as before the settings.
     */
    public function isDispatchSetOn(ProfileAuthorization $profile): bool
    {
        return ($this->dispatch_override ?? $profile->canDispatchSubagents) === true;
    }

    public function isDispatchSetOff(ProfileAuthorization $profile): bool
    {
        return ($this->dispatch_override ?? $profile->canDispatchSubagents) === false;
    }

    /**
     * Whether the agent may dispatch journal subagents: as the owner set it, else as its profile says.
     */
    public function canDispatch(ProfileAuthorization $profile): bool
    {
        return $this->dispatch_override ?? $profile->permitsJournalDispatch();
    }

    public function isCurrentRuntime(AgentSession $session): bool
    {
        return $this->current_session_id === $session->id;
    }

    public function isRetired(): bool
    {
        return $this->retired_at !== null;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    /**
     * Whether another agent dispatched this one, as its parent.
     *
     * @phpstan-assert-if-true !null $this->parent_agent_id
     */
    public function isSubagent(): bool
    {
        return $this->parent_agent_id !== null;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentResource
    {
        return AgentResource::from($this);
    }

    public function assigneeIdentity(): AssigneeIdentity
    {
        return AssigneeIdentity::of($this);
    }

    /**
     * The workspaces the agent's next session works in, the main project's first: every project it was given, each
     * checked ready in its mode in one read; one that is not ready refuses the start by its name. None is scratch.
     *
     * @return list<ProjectWorkspace>
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    public function desiredWorkspaces(): array
    {
        $records = AgentProject::findOfAgent($this->id);
        $projectIds = array_map(fn (AgentProject $record) => $record->project_id, $records);
        $folders = ProjectFolder::findReadyOfProjects($projectIds);
        self::assertFoldersReady($projectIds, $folders);

        return array_map(fn (AgentProject $project) => $folders[$project->project_id]->resolveWorkspace($project->mode), $records);
    }

    /**
     * The mode the agent works in this project in, from its loaded project rows; none when it does not work there.
     */
    public function modeIn(string $projectId): WorkspaceMode|null
    {
        return $this->projectRecords->firstWhere('project_id', $projectId)?->mode;
    }

    // ----------[ Answers ]----------

    public function actorType(): string
    {
        return self::storedType();
    }

    public function actorId(): string
    {
        return $this->id;
    }

    // ----------[ Relations ]----------

    /**
     * The projects the agent works in, each in its mode.
     *
     * @return HasMany<AgentProject, $this>
     */
    public function projectRecords(): HasMany
    {
        return $this->hasMany(AgentProject::class);
    }

    /**
     * The agents this one dispatched.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_agent_id');
    }

    /**
     * @return HasOne<AgentSession, $this>
     */
    public function latestSession(): HasOne
    {
        return $this->hasOne(AgentSession::class)->latestOfMany(['created_at', 'id']);
    }

    // ----------[ Asserts ]----------

    /**
     * @throws DispatchSettingRefused
     */
    private function assertNativeDispatchAllowed(bool $isEnabled, ProfileAuthorization $profile): void
    {
        if ($isEnabled && ! $this->canDispatch($profile)) {
            throw DispatchSettingRefused::journalRequired();
        }
    }

    /**
     * @param  list<string>  $projectIds
     * @param  array<string, ProjectFolder>  $folders
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    private static function assertFoldersReady(array $projectIds, array $folders): void
    {
        foreach ($projectIds as $projectId) {
            if (! isset($folders[$projectId])) {
                throw ProjectFolderRefused::notReady($projectId);
            }
        }
    }

    // ----------[ Internals ]----------

    /**
     * Native dispatch once journal dispatch is set: off when journal is set off or was off before, kept otherwise.
     */
    private function nativeAfterJournalSet(bool $isEnabled, ProfileAuthorization $profile): bool|null
    {
        if (! $isEnabled || ! $this->canDispatch($profile)) {
            return false;
        }

        return $this->native_dispatch_override;
    }

    private function saveProjectRevision(): void
    {
        $this->project_revision++;
        $this->workspace_revision++;
        $this->saveAndAssert();
    }

    // ----------[ Queries ]----------

    /**
     * The workspaces the agent of this id starts its next run in, the main project's first.
     *
     * @return list<ProjectWorkspace>
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    public static function resolveDesiredWorkspacesOf(string $agentId): array
    {
        $agent = self::findExisting($agentId);

        return $agent->desiredWorkspaces();
    }

    /**
     * The agent of this id, locked until the transaction ends while the owner sets its dispatch rights.
     */
    public static function findLockedForSettings(string $id): self
    {
        return self::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * The agent of this id, locked until the transaction ends while its folder changes.
     */
    public static function findLockedForFolderChange(string $id): self
    {
        return self::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * The project the agent of this id works in now, or none.
     */
    public static function resolveProjectOf(string $id): string|null
    {
        return self::query()->whereKey($id)->value('project_id');
    }

    #[Override]
    public static function storedType(): string
    {
        return 'agent';
    }

    /**
     * The subagents the agent started that are not deleted, newest first, at most SUBAGENT_LIST_MAXIMUM of them.
     *
     * @return list<self>
     */
    public static function findSubagentsOf(string $id): array
    {
        $subagents = self::query()
            ->childrenOf([$id])
            ->notDeleted()
            ->withListItemRelations()
            ->lastWorkedFirst()
            ->limit(self::SUBAGENT_LIST_MAXIMUM)
            ->get()
            ->all();

        return array_values($subagents);
    }

    /**
     * The agent of this id, refused as missing when there is none.
     *
     * @throws ModelMissing
     */
    public static function findRequired(string $id): self
    {
        return self::findWithId($id)->getOrThrow(ModelMissing::for(self::class, $id));
    }

    /**
     * The resource of the agent of this id, refused as missing when there is none.
     *
     * @throws ModelMissing
     */
    public static function resolveResourceOf(string $id): AgentResource
    {
        $agent = self::findRequired($id);

        return $agent->asResource();
    }

    /**
     * The agent with this id, if there is one.
     *
     * @return Option<self>
     */
    public static function findWithId(string $id): Option
    {
        return self::query()->whereKey($id)->firstOption();
    }

    /**
     * The agent of this id, refused as missing when there is none.
     *
     * @throws ModelMissing
     */
    public static function findExisting(string $id): self
    {
        return self::findWithId($id)->getOrThrow(ModelMissing::for(self::class, $id));
    }

    /**
     * The owner of the agent's records, Global if it has no project.
     *
     * @throws ModelMissing when there is no such agent
     */
    public static function resolveProjectOwnerOf(string $agentId): ProjectOwner
    {
        return self::findWithId($agentId)
            ->getOrThrow(ModelMissing::for(self::class, $agentId))
            ->projectOwner();
    }

    /**
     * The project owner of each of these agents, by agent id, in one query; an agent with no row is left out.
     *
     * @param  list<string>  $ids
     * @return array<string, ProjectOwner>
     */
    public static function resolveProjectOwnersOf(array $ids): array
    {
        return self::query()
            ->whereKey($ids)
            ->limit(count($ids))
            ->get()
            ->mapWithKeys(fn (self $agent) => [$agent->id => $agent->projectOwner()])
            ->all();
    }

    /**
     * @return Option<ActorReference>
     */
    public static function resolveSoleActorForProfile(string $profile): Option
    {
        $matches = self::query()
            ->ofProfile($profile)
            ->unretired()
            ->limit(2)
            ->get();

        if ($matches->count() !== 1) {
            return None::create();
        }

        return Some::create(ActorReference::of($matches->sole()));
    }

    /**
     * These agents by id, in one query, for trusted Core work over many sessions.
     *
     * @param  list<string>  $ids
     * @return array<string, self>
     */
    public static function findByIds(array $ids): array
    {
        $agents = self::query()->whereKey($ids)->get();

        return $agents->keyBy('id')->all();
    }

    /**
     * Each agent's name with its id, in id order, in one query; an id with no agent keeps the bare id.
     *
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function resolveNamesOf(array $ids): array
    {
        $found = self::findByIds($ids);
        sort($ids, SORT_STRING);

        return array_map(function (string $id) use ($found): string {
            $agent = $found[$id] ?? null;

            if ($agent === null) {
                return $id;
            }

            return "{$agent->name} ({$id})";
        }, $ids);
    }

    /**
     * The inbox a subagent shares with the agent that dispatched it, opened with the brief; none for an agent no other
     * agent dispatched.
     */
    public function findInboxSharedWithParent(): Inbox|null
    {
        if (! $this->isSubagent()) {
            return null;
        }

        $members = InboxMembers::of([ActorReference::forAgent($this->parent_agent_id), ActorReference::of($this)]);

        return Inbox::findAddressedTo($members);
    }

    /**
     * The parent's listed children, oldest first, with their own listed children counted.
     *
     * @return list<self>
     */
    public static function findListedChildrenOf(self $parent): array
    {
        $children = self::query()->childrenOf([$parent->id])->notDeleted()
            ->withCount(['children' => self::shownChildren(...)])
            ->byCreatedAt()->limit(self::CHILD_LIMIT)->get();

        return array_values($children->all());
    }

    /**
     * @return LengthAwarePaginator<int, self>
     */
    public static function findListedInProject(string $projectId, int $page): LengthAwarePaginator
    {
        $projects = RelationRead::complete(max: self::PROJECT_RECORD_LIMIT)->constraint();
        $query = self::query()->listedWithProject($projectId)->with(['projectRecords' => $projects]);

        return self::listedPage($query, $page);
    }

    /**
     * The agents that work in the project now.
     *
     * @return list<self>
     */
    public static function findWorkingIn(string $projectId): array
    {
        return array_values(self::query()->workingIn($projectId)->limit(self::PROJECT_AGENT_LIMIT)->get()->all());
    }

    /**
     * One page of the agents that work in another project or in none, for the owner to grant the project.
     *
     * @return LengthAwarePaginator<int, self>
     */
    public static function findListedOutsideProject(string $projectId, int $page): LengthAwarePaginator
    {
        return self::listedPage(self::query()->outsideProject($projectId), $page);
    }

    /**
     * @param  Builder<self>  $query
     * @return LengthAwarePaginator<int, self>
     */
    private static function listedPage(Builder $query, int $page): LengthAwarePaginator
    {
        $query->unretired()->with('project')->byCreatedAt();
        $total = $query->count();
        $last = max(1, (int) ceil($total / self::PROJECT_LIST_MAXIMUM));

        return $query->paginate(self::PROJECT_LIST_MAXIMUM, page: min($page, $last), total: $total);
    }

    // ----------[ Scopes ]----------

    /**
     * The agents with their newest session loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withLatestSession(Builder $query): void
    {
        $query->with('latestSession');
    }

    /**
     * The agents that run under the profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProfile(Builder $query, string $profile): void
    {
        $query->where('profile_key', $profile);
    }

    /**
     * The agents not retired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unretired(Builder $query): void
    {
        $query->whereNull('retired_at');
    }

    /**
     * The rows by name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byName(Builder $query): void
    {
        $query->orderBy('name');
    }

    /**
     * The agents of the selection's projects, for an agent list; agents carry no scope of their own.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inSelection(Builder $query, ProjectSelection $selection): void
    {
        new ProjectScope(static fn () => $selection, false)->apply($query, $query->getModel());
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $parentIds
     */
    #[Scope]
    protected function childrenOf(Builder $query, array $parentIds): void
    {
        $query->whereIn('parent_agent_id', $parentIds);
    }

    /**
     * The children a list counts: those not deleted.
     *
     * @param  Builder<self>  $query
     */
    private static function shownChildren(Builder $query): void
    {
        $query->notDeleted();
    }

    /**
     * The agents not deleted, the ones a list shows.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notDeleted(Builder $query): void
    {
        $query->whereNull($query->getModel()->qualifyColumn('deleted_at'));
    }

    /**
     * Leaves out the subagents other agents started.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notSubagents(Builder $query): void
    {
        $query->whereNull($query->getModel()->qualifyColumn('parent_agent_id'));
    }

    /**
     * Loads what an agent's list item shows: its newest session and its project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withListItemRelations(Builder $query): void
    {
        $query->with(['latestSession', 'project']);
    }

    /**
     * Newest work first: the agents whose row changed last.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastWorkedFirst(Builder $query): void
    {
        $query->orderByDesc($query->getModel()->qualifyColumn('updated_at'));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function workingIn(Builder $query, string $projectId): void
    {
        $query->whereHas('projectRecords', fn (Builder $records) => $records->where('project_id', $projectId));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function outsideProject(Builder $query, string $projectId): void
    {
        $listed = self::query()->listedWithProject($projectId)->select('id');
        $query->whereNotIn('id', $listed);
    }

    /**
     * The project page lists agents whose records belong here as well as agents assigned to work in this folder.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listedWithProject(Builder $query, string $projectId): void
    {
        $query->where(fn (Builder $listed) => $listed->where('project_id', $projectId)->orWhere->workingIn($projectId));
    }
}
