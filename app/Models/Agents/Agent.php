<?php

declare(strict_types=1);

namespace App\Models\Agents;

use App\Actors\Contracts\RecipientActor;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Drivers\Enums\ExecutablePlace;
use App\Agents\Enums\AgentPlace;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\RunningRuntime;
use App\Assignments\Contracts\Assignee;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersByCreation;
use App\Concerns\OrdersById;
use App\Concerns\TakesPartInMessages;
use App\Contracts\Events\EventSource;
use App\Events\Sessions\AgentDriverTypePreferred;
use App\Events\Sessions\AgentProjectAccessRevised;
use App\Events\Sessions\AgentProjectAssigned;
use App\Events\Sessions\AgentProjectUnassigned;
use App\Events\Sessions\AgentRetired;
use App\Events\Sessions\AgentRuntimeAdopted;
use App\Events\Sessions\AgentScratchHostKept;
use App\Events\Sessions\AgentWorkspaceSelected;
use App\Exceptions\ModelMissing;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Models\Inboxes\InboxMember;
use App\Models\Projects\Host;
use App\Models\Projects\Project;
use App\Models\Support\HasProjectColumn;
use App\Models\Support\JournalModel;
use App\Models\Support\ProjectScope;
use App\Projects\Contracts\AgentPlacement;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Values\ProjectWorkspace;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Values\StartPolicy;
use App\Support\ActorReference;
use App\Support\AssigneeIdentity;
use App\Values\MachineLogin;
use App\Values\ProjectOwner;
use App\Values\ProjectSelection;
use App\Values\StackTarget;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
 * @property string|null $current_grant_id
 * @property int $workspace_revision
 * @property AgentPlace $place
 * @property string|null $scratch_host_id
 * @property int $project_revision
 * @property CarbonImmutable|null $retired_at
 * @property string|null $current_session_id
 * @property-read AgentSession|null $latestSession
 * @property int $runtime_generation
 * @property DriverType|null $driver_type_preference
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'retired_at' => 'datetime',
            'project_revision' => 'integer',
            'driver_type_preference' => DriverType::class,
            'workspace_revision' => 'integer',
            'place' => AgentPlace::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new agent with no project yet, the profile it uses by default and where it runs; AgentCreation grants its
     * workspace.
     */
    public static function create(string $name, string $profileKey, AgentPlace $place = AgentPlace::Container): self
    {
        $agent = new self();
        $agent->name = $name;
        $agent->profile_key = $profileKey;
        $agent->place = $place;
        $agent->project_revision = 0;
        $agent->workspace_revision = 0;
        $agent->saveAndAssert();

        return $agent;
    }

    // ----------[ Mutations ]----------

    /**
     * Moves the agent to work under the grant of another project and advances the project revision.
     */
    public function assignWorkspace(AgentProjectGrant $grant): void
    {
        $earlier = $this->projectOwner();
        $this->project_id = $grant->project_id;
        $this->current_grant_id = $grant->id;
        $this->project_revision++;
        $this->saveAndAssert();

        $this->raise(new AgentProjectAssigned(
            $this->id,
            $grant->project_id,
            $earlier->key(),
            Project::resolveContainerFolderOf($grant->project_id),
        ));
    }

    /**
     * Clears the workspace and advances the project revision.
     */
    public function unassignProject(): void
    {
        $earlier = $this->projectOwner()->projectId();
        $this->project_id = null;
        $this->current_grant_id = null;
        $this->project_revision++;
        $this->saveAndAssert();
        $this->raise(new AgentProjectUnassigned($this->id, $earlier));
    }

    /**
     * Advances the project revision once the owner saved an edit of the agent's project access, so an edit made from
     * an older view is refused.
     */
    public function reviseProjectAccess(): void
    {
        $this->project_revision++;
        $this->saveAndAssert();
        $this->raise(new AgentProjectAccessRevised($this->id, $this->project_revision));
    }

    /**
     * Works in the grant's project from now on, in the workspace the grant names.
     */
    public function workIn(AgentProjectGrant $grant): void
    {
        $this->project_id = $grant->project_id;
        $this->current_grant_id = $grant->id;
        $this->workspace_revision++;
        $this->saveAndAssert();
        $this->raise(new AgentWorkspaceSelected($this->id, $grant->project_id, $grant->id));
    }

    /**
     * Keeps the serving host for the agent’s next scratch start.
     */
    public function keepScratchHost(string $hostId): void
    {
        if ($this->scratch_host_id === $hostId) {
            return;
        }

        $this->scratch_host_id = $hostId;
        $this->saveAndAssert();
        $this->raise(new AgentScratchHostKept($this->id, $hostId));
    }

    /**
     * The driver type this agent's starts use from now on when they name none, kept once a start that asked to save it
     * runs.
     */
    public function preferDriverType(DriverType $driverType): void
    {
        $this->driver_type_preference = $driverType;
        $this->saveAndAssert();
        $this->raise(new AgentDriverTypePreferred($this->id, $driverType));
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

    // ----------[ Transformers ]----------

    /**
     * The policy a start of the agent runs under: the profile's, or the same on the machine for an agent placed there.
     */
    public function placedPolicy(StartPolicy $policy): StartPolicy
    {
        if ($this->place === AgentPlace::Machine) {
            return $policy->onMachine();
        }

        return $policy;
    }

    /**
     * Where a driver of the agent runs from on the host: from the machine itself for an agent placed there, else as
     * the host arranges.
     */
    public function executablePlaceOn(Host $host): ExecutablePlace
    {
        if ($this->place === AgentPlace::Machine) {
            return ExecutablePlace::Machine;
        }

        return $host->executablePlace();
    }

    /**
     * The machine's own login a start of the agent on the host signs in with, when its driver runs from the machine
     * itself; none when it runs on a saved account.
     */
    public function machineLoginOn(Host $host): MachineLogin|null
    {
        if ($this->executablePlaceOn($host) === ExecutablePlace::Machine) {
            return new MachineLogin($host->id);
        }

        return null;
    }

    public function assigneeIdentity(): AssigneeIdentity
    {
        return AssigneeIdentity::of($this);
    }

    /**
     * The runtime of the current session, when that session runs under a driver that can be asked for a turn.
     *
     * @return Option<RunningRuntime>
     */
    public function currentRuntime(): Option
    {
        if ($this->current_session_id === null || ! AgentRuntime::canActForSession($this->current_session_id)) {
            return None::create();
        }

        $target = new StackTarget($this->id, $this->current_session_id);

        return Some::create(new RunningRuntime($target, $this->runtime_generation));
    }

    /**
     * The workspace the agent uses on its next start, if it has a project.
     *
     * @return Option<ProjectWorkspace>
     */
    public function currentWorkspace(): Option
    {
        if ($this->current_grant_id === null) {
            return None::create();
        }

        return Some::create(AgentProjectGrant::resolveWorkspaceOf($this->current_grant_id));
    }

    /**
     * The workspace the agent uses on its next start, read from the workspaces of grants already read, by grant id.
     *
     * @param  array<string, ProjectWorkspace>  $workspaces
     * @return Option<ProjectWorkspace>
     */
    public function currentWorkspaceAmong(array $workspaces): Option
    {
        return Option::fromArraysValue($workspaces, $this->current_grant_id);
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
     * @return HasOne<AgentSession, $this>
     */
    public function latestSession(): HasOne
    {
        return $this->hasOne(AgentSession::class)->latestOfMany(['created_at', 'id']);
    }

    // ----------[ Asserts ]----------

    public function assertRevisionSeen(int $revision): void
    {
        if ($this->project_revision !== $revision) {
            throw AgentProjectChangeRefused::changedSinceSeen($this->name);
        }
    }

    // ----------[ Queries ]----------

    /**
     * @throws AgentProjectChangeRefused
     */
    /**
     * The project the agent of this id works in now, or none.
     */
    public static function resolveProjectOf(string $id): string|null
    {
        return self::query()->whereKey($id)->value('project_id');
    }

    /**
     * Whether the agent of the id runs on the machine itself.
     */
    public static function isPlacedOnMachine(string $id): bool
    {
        return self::query()->whereKey($id)->placedOnMachine()->exists();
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
     * @return LengthAwarePaginator<int, self>
     */
    public static function findListedInProject(string $projectId, int $page): LengthAwarePaginator
    {
        return self::listedPage(self::query()->inSelection(ProjectSelection::of($projectId)), $page);
    }

    /**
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
     * Agents placed on the machine itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function placedOnMachine(Builder $query): void
    {
        $query->where('place', AgentPlace::Machine);
    }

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
     */
    #[Scope]
    protected function outsideProject(Builder $query, string $projectId): void
    {
        $query->where(fn (Builder $outside) => $outside
            ->where('project_id', '!=', $projectId)
            ->orWhereNull('project_id'));
    }
}
