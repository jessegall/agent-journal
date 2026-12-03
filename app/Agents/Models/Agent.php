<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Actors\Contracts\RecipientActor;
use App\Agents\Concerns\HasProjectColumn;
use App\Agents\Events\AgentProjectAssigned;
use App\Agents\Events\AgentRetired;
use App\Agents\Events\AgentRuntimeAdopted;
use App\Agents\Events\AgentWorkspaceLeft;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Resources\AgentResource;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Dtos\InboxMembers;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Projects\Contracts\AgentPlacement;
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
use App\Support\Concerns\TakesPartInMessages;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectScope;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Attributes\Scope;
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
 * @property WorkspaceMode|null $workspace_mode
 * @property int $workspace_revision
 * @property string|null $parent_agent_id
 * @property-read int $children_count
 * @property int $project_revision
 * @property CarbonImmutable|null $retired_at
 * @property string|null $current_session_id
 * @property-read AgentSession|null $latestSession
 * @property int $runtime_generation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Project|null $project
 * @property-read Collection<int, InboxMember> $inboxMemberships
 * @property-read int|null $inbox_memberships_count
 *
 * @mixin \Eloquent
 */
final class Agent extends JournalModel implements
    AgentPlacement,
    Assignee,
    EventSource,
    MessageReceiver,
    MessageSender,
    ProjectOwned,
    ReadableModel,
    RecipientActor
{
    use BoundedReads;
    use HasProjectColumn;
    use Linkable;
    use OrdersByCreation;
    use OrdersById;
    use TakesPartInMessages;

    private const int PROJECT_LIST_MAXIMUM = 100;

    /**
     * The most agents a removed project moves out at once.
     */
    private const int PROJECT_AGENT_LIMIT = 500;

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
            'project_revision' => 'integer',
            'workspace_revision' => 'integer',
            'workspace_mode' => WorkspaceMode::class,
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
     * Works in the folder's project, in the mode given, from its next start; the same project and mode again changes
     * nothing, even while a session runs.
     *
     * @throws AgentProjectChangeRefused when a session of the agent still runs
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    public function workInFolder(ProjectFolder $folder, WorkspaceMode $mode): void
    {
        if ($this->worksIn($folder->project_id, $mode)) {
            return;
        }

        $this->assertEndedSession();
        $folder->assertUsableIn($mode);
        $earlierOwnerKey = $this->projectOwner()->key();
        $this->project_id = $folder->project_id;
        $this->workspace_mode = $mode;
        $this->savePlacement();

        $containerFolder = Project::resolveContainerFolderOf($folder->project_id);
        $this->raise(new AgentProjectAssigned($this->id, $folder->project_id, $earlierOwnerKey, $containerFolder));
    }

    /**
     * Leaves the project the agent works in, as its removal asks: the agent starts in scratch from now on.
     */
    public function leaveWorkspace(): void
    {
        $projectId = $this->project_id;

        if ($projectId === null) {
            return;
        }

        $this->project_id = null;
        $this->workspace_mode = null;
        $this->savePlacement();
        $this->raise(new AgentWorkspaceLeft($this->id, $projectId));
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

    // ----------[ Predicates ]----------

    public function isCurrentRuntime(AgentSession $session): bool
    {
        return $this->current_session_id === $session->id;
    }

    public function isRetired(): bool
    {
        return $this->retired_at !== null;
    }

    /**
     * Whether the agent works in this project in this mode already.
     */
    public function worksIn(string $projectId, WorkspaceMode $mode): bool
    {
        return $this->project_id === $projectId && $this->workspace_mode === $mode;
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
     * The workspace the agent uses on its next start: its project's ready folder in its mode, or none for scratch.
     *
     * @return Option<ProjectWorkspace>
     */
    public function currentWorkspace(): Option
    {
        if ($this->project_id === null || $this->workspace_mode === null) {
            return None::create();
        }

        $folder = ProjectFolder::findReadyOfProject($this->project_id);

        if ($folder === null) {
            return None::create();
        }

        return Some::create($folder->resolveWorkspace($this->workspace_mode));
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
     * @throws AgentProjectChangeRefused when a session of the agent still runs
     */
    private function assertEndedSession(): void
    {
        if (AgentSession::findLiveOf($this->id) !== null) {
            throw AgentProjectChangeRefused::sessionRunning($this->name);
        }
    }

    // ----------[ Internals ]----------

    private function savePlacement(): void
    {
        $this->project_revision++;
        $this->workspace_revision++;
        $this->saveAndAssert();
    }

    // ----------[ Queries ]----------

    /**
     * The agent of this id, locked until the transaction ends while its folder changes.
     */
    public static function findLockedForPlacement(string $id): self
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

        $members = new InboxMembers([ActorReference::forAgent($this->parent_agent_id), ActorReference::of($this)]);

        return Inbox::findAddressedTo($members);
    }

    /**
     * The agents the parent dispatched, oldest first, each with how many it dispatched in turn.
     *
     * @return list<self>
     */
    public static function findChildrenOf(self $parent): array
    {
        $children = self::query()->childrenOf([$parent->id])->withCount('children')->byCreatedAt()
            ->limit(self::CHILD_LIMIT)->get();

        return array_values($children->all());
    }

    /**
     * @return LengthAwarePaginator<int, self>
     */
    public static function findListedInProject(string $projectId, int $page): LengthAwarePaginator
    {
        return self::listedPage(self::query()->inSelection(ProjectSelection::of($projectId)), $page);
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function workingIn(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function outsideProject(Builder $query, string $projectId): void
    {
        $query->where(fn (Builder $outside) => $outside
            ->where('project_id', '!=', $projectId)
            ->orWhereNull('project_id'));
    }
}
