<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Records\Contracts\Numbered;
use App\Models\Support\Concerns\HasNumber;
use App\Access\Data\SessionAuthorization;
use App\Actors\ActorReference;
use App\Actors\Concerns\HasDefaultInbox;
use App\Actors\Contracts\DefaultInboxHolder;
use App\Actors\Contracts\RecipientActor;
use App\Agents\Concerns\HasProjectColumn;
use App\Agents\Contracts\EditorBinding;
use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Dtos\ToolLine;
use App\Agents\Enums\DispatchSetting;
use App\Agents\Events\AgentDeleted;
use App\Agents\Events\AgentDispatchChanged;
use App\Agents\Events\AgentProjectsChanged;
use App\Agents\Events\AgentRenamed;
use App\Agents\Events\AgentRetired;
use App\Agents\Events\AgentRuntimeAdopted;
use App\Agents\Exceptions\DispatchSettingRefused;
use App\Agents\Models\Concerns\Api\AgentRelationApi;
use App\Agents\Resources\AgentProjectResource;
use App\Agents\Resources\AgentResource;
use App\Agents\Support\EditorInbox;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Models\Message;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ReadOnlyRelation;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Casts\StringValueCast;
use App\Models\Support\Contracts\EventSource;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectScope;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Dtos\ProjectSelection;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectWorktree;
use App\Records\RecordMetadata;
use App\Sessions\Exceptions\AgentNotAvailable;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Models\SkillReadEntry;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Concerns\OrdersByCreation;
use App\Support\Concerns\OrdersById;
use App\Support\Concerns\ParticipatesInMessages;
use App\Support\IdList;
use App\Support\IdListPage;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $name
 * @property string|null $project_id
 * @property StartProfileKey|null $profile_key
 * @property int $project_revision
 * @property int $workspace_revision
 * @property CarbonImmutable|null $retired_at
 * @property string|null $current_session_id
 * @property int $runtime_generation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $parent_agent_id
 * @property string|null $default_inbox_id
 * @property bool|null $dispatch_override
 * @property bool|null $native_dispatch_override
 * @property CarbonImmutable|null $deleted_at
 * @property string $number_group_id
 * @property int $number
 * @property-read Collection<int, ActivityEntry> $activityEntries
 * @property-read int|null $activity_entries_count
 * @property-read Collection<int, AgentProject> $agentProjects
 * @property-read int|null $agent_projects_count
 * @property-read Collection<int, AgentSession> $agentSessions
 * @property-read int|null $agent_sessions_count
 * @property-read Collection<int, Agent> $children
 * @property-read int|null $children_count
 * @property-read Inbox|null $defaultInbox
 * @property-read Option<EditorInbox> $editor_inbox
 * @property-read AgentFocus|null $focus
 * @property-read Collection<int, InboxMember> $inboxMemberships
 * @property-read int|null $inbox_memberships_count
 * @property-read Collection<int, Message> $inboxMessages
 * @property-read int|null $inbox_messages_count
 * @property-read AgentSession|null $latestSession
 * @property-read AgentSession|null $liveSession
 * @property-read Collection<int, PendingAgentMessage> $locked_waiting_messages
 * @property-read non-falsy-string $name_with_id
 * @property-read Collection<int, AgentToolCall> $newest_tool_calls
 * @property-read AgentRestart|null $openRestart
 * @property-read Agent|null $parentAgent
 * @property-read Option<InboxMemberGroup> $parent_inbox_members
 * @property-read Project|null $project
 * @property-read Collection<int, AgentProject> $projectRecords
 * @property-read int|null $project_records_count
 * @property-read AgentProjectSetData $project_set
 * @property-read Collection<int, ProjectWorktree> $projectWorktrees
 * @property-read int|null $project_worktrees_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, AgentRestart> $restarts
 * @property-read int|null $restarts_count
 * @property-read Collection<int, AgentSession> $runningSessions
 * @property-read int|null $running_sessions_count
 * @property-read AgentRunningTool|null $runningTool
 * @property-read Collection<int, SkillReadEntry> $skillReads
 * @property-read int|null $skill_reads_count
 * @property-read AgentStartChoice|null $startChoice
 * @property-read Collection<int, AgentStop> $stops
 * @property-read int|null $stops_count
 * @property-read Collection<int, AgentToolCall> $toolCalls
 * @property-read int|null $tool_calls_count
 * @property-read Collection<int, AgentToolCall> $tool_calls_past_limit
 * @property-read Collection<int, PendingAgentMessage> $waitingMessages
 * @property-read int|null $waiting_messages_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
class Agent extends JournalModel implements
    Assignee,
    DefaultInboxHolder,
    EventSource,
    MessageReceiver,
    MessageSender,
    Numbered,
    ProjectOwned,
    RecipientActor,
    RootModel
{
    use AgentRelationApi;
    use HasDefaultInbox;
    use HasNumber;
    use HasProjectColumn;
    use Linkable;
    use OrdersByCreation;
    use OrdersById;
    use ParticipatesInMessages;

    /**
     * The most subagents an agent's page lists.
     */
    public const int SUBAGENT_LIST_MAXIMUM = 100;

    /**
     * The most agents one removal of a project lets go of the project.
     */
    public const int PROJECT_REMOVAL_BATCH = 500;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.StartProfileKey::class,
            'retired_at' => 'datetime',
            'deleted_at' => 'datetime',
            'number' => 'integer',
            'project_revision' => 'integer',
            'workspace_revision' => 'integer',
            'dispatch_override' => 'boolean',
            'native_dispatch_override' => 'boolean',
        ];
    }

    /**
     * An agent made without a name is named for the number it was just given.
     */
    protected static function booted(): void
    {
        static::creating(static function (self $agent): void {
            $agent->name ??= "Agent {$agent->number}";
        });
    }

    // ----------[ Constructors ]----------

    /**
     * A new agent, working in scratch until it is given a folder, on the profile given or on none; its records belong to
     * the project given, as the local project's do, or to none. Without a name it is named for its number.
     */
    public static function create(
        string|null $name = null,
        Project|null $recordProject = null,
        StartProfileKey|null $profileKey = null,
    ): self {
        $agent = self::named($name, $profileKey);
        $agent->project_id = $recordProject?->id;
        $agent->saveAndAssert();

        return $agent;
    }

    /**
     * A new agent the parent agent starts as its child.
     */
    public static function createForParent(
        self $parent,
        string|null $name = null,
        StartProfileKey|null $profileKey = null,
    ): self {
        $agent = self::named($name, $profileKey);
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
     *
     * @param  string|list<string>  ...$previousProjectIds
     */
    public function workIn(
        AgentProjectSetData $projects,
        string $previousOwnerKey,
        array|string ...$previousProjectIds,
    ): void {
        $flatIds = IdList::flatten($previousProjectIds);
        $this->project_id = $projects->mainProjectId;
        $this->saveProjectRevision();

        $this->raise(new AgentProjectsChanged(
            $this->id,
            $projects->mainProjectId,
            $projects->projectIds(),
            $previousOwnerKey,
            $flatIds,
        ));
    }

    /**
     * The agent's project records become the set and it works in it; the left and old main records go first, so one
     * main record is held at every moment.
     */
    public function setProjects(AgentProjectSetData $projects): void
    {
        $previousOwnerKey = $this->projectOwner()->key();
        $this->load('projectRecords');
        $previousProjectIds = $this->project_set->projectIds();

        $this->writeProjectRecords($projects);
        $this->workIn($projects, $previousOwnerKey, ...$previousProjectIds);
    }

    /**
     * Writes one project record per project of the set over the loaded records, keeping those it still names.
     */
    private function writeProjectRecords(AgentProjectSetData $projects): void
    {
        $kept = $this->keepProjectRecordsOf($projects);

        foreach ($projects->projects as $choice) {
            $isMain = $choice->projectId === $projects->mainProjectId;
            $this->writeProjectRecord($choice, $isMain, Option::fromValue($kept[$choice->projectId] ?? null));
        }

        $this->unsetRelation('projectRecords');
    }

    /** Changes the name shown for this agent. */
    public function rename(string $name): void
    {
        $this->name = $name;
        $this->saveAndAssert();
        $this->loadMissing('projectRecords');
        $this->raise(new AgentRenamed($this->id, $this->project_set->projectIds()));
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
    public function setDispatch(DispatchSetting $setting, bool $isEnabled, SessionAuthorization $profile): void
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
    public function canDispatchNative(SessionAuthorization $profile): bool
    {
        $canDispatchNative = $this->native_dispatch_override ?? $profile->canDispatchNativeSubagents;

        return $this->canDispatch($profile) && $canDispatchNative;
    }

    /**
     * Whether its dispatch is set off, by the owner or by its profile: such an agent starts no other agent. With
     * neither set, its grants alone decide, as before the settings.
     */
    public function isDispatchSetOn(SessionAuthorization $profile): bool
    {
        return ($this->dispatch_override ?? $profile->canDispatchSubagents) === true;
    }

    public function isDispatchSetOff(SessionAuthorization $profile): bool
    {
        return ($this->dispatch_override ?? $profile->canDispatchSubagents) === false;
    }

    /**
     * Whether the agent may dispatch journal subagents: as the owner set it, else as its profile says.
     */
    public function canDispatch(SessionAuthorization $profile): bool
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

    public function hasSkillRead(string $entryId): bool
    {
        return $this->skillReads()->whereKey($entryId)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The inbox the agent shares with the agent that dispatched it, found among its memberships; none for an agent with
     * no parent or no such inbox.
     *
     * @return Option<Inbox>
     */
    public function parentInbox(): Option
    {
        return $this->parent_inbox_members->flatMap($this->inboxAddressedTo(...));
    }

    /**
     * The ids of the agent's running sessions, oldest first, at most one read's worth.
     *
     * @return list<string>
     */
    public function runningSessionIds(): array
    {
        $ids = $this->runningSessions()->firstRunningBatch()->pluck('id');

        return array_values($ids->map(strval(...))->all());
    }

    /**
     * This agent, every agent it dispatched and those dispatched below, read through the children relation, so each
     * is read under this agent's lock.
     *
     * @return list<self>
     */
    public function withDescendants(): array
    {
        $line = [$this];

        for ($position = 0; $position < count($line); $position++) {
            array_push($line, ...$line[$position]->children->all());
        }

        return $line;
    }

    /**
     * The agent's first recorded skill reads, at most this many.
     *
     * @return Collection<int, SkillReadEntry>
     */
    public function firstSkillReads(int $limit): Collection
    {
        return $this->skillReads()->limit($limit)->get();
    }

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
     * The mode the agent works in this project in, from its loaded project rows; none when it does not work there.
     */
    public function modeIn(string $projectId): WorkspaceMode|null
    {
        return $this->projectRecords->firstWhere('project_id', $projectId)?->mode;
    }

    public function actorType(): string
    {
        return self::storedType();
    }

    public function actorId(): string
    {
        return $this->id;
    }

    /**
     * The name the actor is shown by: its own name.
     */
    #[Override]
    public function displayName(): string
    {
        return $this->name;
    }

    /**
     * The agent's worktree of the project, none before one was reserved.
     *
     * @return Option<ProjectWorktree>
     */
    public function worktreeIn(string $projectId): Option
    {
        return Option::fromValue($this->projectWorktrees()->inProject($projectId)->first());
    }

    // ----------[ Accessors ]----------

    /**
     * The inbox the agent edits through now; none for an agent that edits nothing, or when no domain gives agents
     * editors.
     *
     * @return Attribute<Option<EditorInbox>, never>
     */
    protected function editorInbox(): Attribute
    {
        return Accessor::get(function () {
            if ($this->relationResolver(self::class, 'currentScriptEditorBinding') === null) {
                return None::create();
            }

            $binding = $this->getRelationValue('currentScriptEditorBinding');

            return Option::fromValue($binding)->map($this->editorInboxOf(...));
        });
    }

    /**
     * The messages waiting for the agent, oldest first, as many as one answer hands over, locked to be handed over.
     *
     * @return Attribute<Collection<int, PendingAgentMessage>, never>
     */
    protected function lockedWaitingMessages(): Attribute
    {
        return Accessor::get(fn () => $this->waitingMessages()->locked()->get());
    }

    /**
     * The projects the agent works in, with its main one.
     *
     * @return Attribute<AgentProjectSetData, never>
     */
    protected function projectSet(): Attribute
    {
        return Accessor::get(fn () => AgentProjectSetData::fromRecords(
            $this->projectRecords->values()->map(self::resourceOf(...)),
        ));
    }

    /**
     * The members of the inbox this subagent shares with the agent that dispatched it; none when no agent did.
     *
     * @return Attribute<Option<InboxMemberGroup>, never>
     */
    protected function parentInboxMembers(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->parent_agent_id)->map($this->membersWithParent(...)));
    }

    /**
     * The agent's name followed by its id, as refusals name it.
     *
     * @return Attribute<non-falsy-string, never>
     */
    protected function nameWithId(): Attribute
    {
        return Accessor::get(fn () => "{$this->name} ({$this->id})");
    }

    /**
     * The agent's newest tool calls, as many as its log keeps.
     *
     * @return Attribute<Collection<int, AgentToolCall>, never>
     */
    protected function newestToolCalls(): Attribute
    {
        return Accessor::get(fn () => $this->toolCalls()->newestFirst()->limit(AgentToolCall::LOG_LIMIT)->get());
    }

    /**
     * The tool calls older than those the log keeps, at most one log's worth.
     *
     * @return Attribute<Collection<int, AgentToolCall>, never>
     */
    protected function toolCallsPastLimit(): Attribute
    {
        return Accessor::get(
            fn () => $this->toolCalls()->newestFirst()->offset(AgentToolCall::LOG_LIMIT)->limit(AgentToolCall::LOG_LIMIT)->get(),
        );
    }

    // ----------[ Relations ]----------

    /**
     * The messages waiting for the agent, oldest first, as many as one answer hands over.
     *
     * @return HasMany<PendingAgentMessage, $this>
     */
    #[ReadOnlyRelation]
    public function waitingMessages(): HasMany
    {
        $messages = $this->hasMany(PendingAgentMessage::class, 'actor_id')->acrossActors();

        return $messages->where('actor_type', self::storedType())->deliveryBatch();
    }

    /**
     * @return HasMany<SkillReadEntry, $this>
     */
    public function skillReads(): HasMany
    {
        return $this->hasMany(SkillReadEntry::class);
    }

    /**
     * @return HasOne<AgentStartChoice, $this>
     */
    public function startChoice(): HasOne
    {
        return $this->hasOne(AgentStartChoice::class);
    }

    /**
     * @return HasOne<AgentRunningTool, $this>
     */
    public function runningTool(): HasOne
    {
        return $this->hasOne(AgentRunningTool::class);
    }

    /**
     * @return HasOne<AgentFocus, $this>
     */
    public function focus(): HasOne
    {
        return $this->hasOne(AgentFocus::class);
    }

    /**
     * The restarts asked of the agent.
     *
     * @return HasMany<AgentRestart, $this>
     */
    public function restarts(): HasMany
    {
        return $this->hasMany(AgentRestart::class);
    }

    /**
     * The projects the agent works in, each in its mode.
     *
     * @return HasMany<AgentProject, $this>
     */
    public function projectRecords(): HasMany
    {
        return $this->hasMany(AgentProject::class)->orderByDesc('is_main')->orderBy('created_at')->orderBy('id');
    }

    /**
     * The workspaces the agent works in, its main project first.
     *
     * @return list<ProjectWorkspace>
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    public function desiredWorkspaces(): array
    {
        $this->loadMissing('projectRecords.readyFolder');

        $workspaces = array_map(self::workspaceOf(...), $this->projectRecords->all());

        return array_values($workspaces);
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
     * The agent's restart that is not settled yet.
     *
     * @return HasOne<AgentRestart, $this>
     */
    public function openRestart(): HasOne
    {
        return $this->hasOne(AgentRestart::class)->whereNull('settled_at');
    }

    /**
     * @return HasOne<AgentSession, $this>
     */
    public function latestSession(): HasOne
    {
        return $this->hasOne(AgentSession::class)->latestOfMany(['created_at', 'id']);
    }

    /**
     * The agent's newest running session, while one runs.
     *
     * @return HasOne<AgentSession, $this>
     */
    public function liveSession(): HasOne
    {
        return $this->hasOne(AgentSession::class)->running()->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * The agent's sessions that are running.
     *
     * @return HasMany<AgentSession, $this>
     */
    public function runningSessions(): HasMany
    {
        return $this->hasMany(AgentSession::class)->running();
    }

    /**
     * The agent's hooks let a tool call run, named by the line.
     */
    public function startTool(ToolLine $line): void
    {
        $found = Option::fromValue($this->runningTool);

        if ($found->isEmpty()) {
            $this->createAgentRunningTool($line);

            return;
        }

        $found->get()->start($line);
    }

    /**
     * The agent's running tool call finished; its line stays a while.
     */
    public function finishTool(): void
    {
        $this->runningTool?->finish();
    }

    /**
     * A new turn or context of the agent began, so no tool call is named.
     */
    public function clearTool(): void
    {
        $this->runningTool?->clear();
    }

    /**
     * Every inbox membership the agent held, those it left included.
     *
     * @return HasMany<InboxMember, $this>
     */
    public function inboxMemberships(): HasMany
    {
        return $this->hasMany(InboxMember::class, 'actor_id')->ofActorType(self::storedType());
    }

    /**
     * @return HasMany<AgentProject, $this>
     */
    public function agentProjects(): HasMany
    {
        return $this->hasMany(AgentProject::class, 'agent_id');
    }

    /**
     * @return HasMany<AgentSession, $this>
     */
    public function agentSessions(): HasMany
    {
        return $this->hasMany(AgentSession::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an agent that was retired.
     *
     * @throws AgentNotAvailable
     */
    public function assertNotRetired(): void
    {
        if ($this->isRetired()) {
            throw AgentNotAvailable::forAgent($this->id);
        }
    }

    /**
     * @throws DispatchSettingRefused
     */
    private function assertNativeDispatchAllowed(bool $isEnabled, SessionAuthorization $profile): void
    {
        if ($this->hasUnavailableDispatchProfile($isEnabled, $profile)) {
            throw DispatchSettingRefused::journalRequired();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The parent agent and this one, as the members of the inbox they share.
     */
    private function membersWithParent(string $parentId): InboxMemberGroup
    {
        return InboxMemberGroup::of([ActorReference::forAgent($parentId), ActorReference::of($this)]);
    }

    /**
     * Deletes the project records the set leaves and keeps the others as no longer main, by project.
     *
     * @return array<string, AgentProject>
     */
    private function keepProjectRecordsOf(AgentProjectSetData $projects): array
    {
        $kept = [];

        foreach ($this->projectRecords->values() as $record) {
            $choice = $projects->choiceOf($record->project_id);

            if ($choice->isEmpty()) {
                $this->deleteAgentProject($record->id);

                continue;
            }

            $record->keep($choice->get(), false);
            $kept[$record->project_id] = $record;
        }

        return $kept;
    }

    /**
     * @param  Option<AgentProject>  $kept
     */
    private function writeProjectRecord(AgentProjectChoiceData $choice, bool $isMain, Option $kept): void
    {
        if ($kept->isEmpty()) {
            $this->createAgentProject($choice, $isMain);

            return;
        }

        $kept->get()->keep($choice, $isMain);
    }

    private static function workspaceOf(AgentProject $record): ProjectWorkspace
    {
        return $record->workspace();
    }

    private static function resourceOf(AgentProject $record): AgentProjectResource
    {
        return $record->asResource();
    }

    /**
     * Native dispatch once journal dispatch is set: off when journal is set off or was off before, kept otherwise.
     */
    private function nativeAfterJournalSet(bool $isEnabled, SessionAuthorization $profile): bool|null
    {
        if ($this->isDispatchUnavailable($isEnabled, $profile)) {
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

    private static function named(string|null $name, StartProfileKey|null $profileKey): self
    {
        $agent = new self();

        if ($name !== null) {
            $agent->name = $name;
        }

        $agent->profile_key = $profileKey;
        $agent->project_revision = 0;
        $agent->workspace_revision = 0;

        return $agent;
    }

    #[Override]
    public static function storedType(): string
    {
        return 'agent';
    }

    // ----------[ Scopes ]----------

    /**
     * The records with their latest session loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function loadingLatestSession(Builder $query): void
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
     * The agents not retired on one page after its cursor, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function unretiredOnIdPage(Builder $query, IdListPage $page): void
    {
        $query->unretired()->oldestFirst()->onIdPage($page);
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
    #[Scope, ResolverNarrowing]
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
     * The agents that are active members of the inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function activeMemberOfInbox(Builder $query, string $inboxId): void
    {
        $query->whereHas(
            'inboxMemberships',
            static fn (Builder $member) => $member->active()->where('inbox_id', $inboxId),
        );
    }

    /**
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$parentIds
     */
    #[Scope]
    protected function childrenOf(Builder $query, array|string ...$parentIds): void
    {
        $flatParentIds = IdList::flatten($parentIds);

        $query->whereIn('parent_agent_id', $flatParentIds);
    }

    /**
     * The parent's children that are not deleted, oldest first, as many as a subagent list shows, each with its own
     * children that are not deleted counted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listedChildrenOf(Builder $query, string $agentId): void
    {
        $query->childrenOf($agentId)->notDeleted()
            ->withCount(['children' => self::countedChildren(...)])
            ->byCreatedAt()
            ->limit(self::SUBAGENT_LIST_MAXIMUM);
    }

    /**
     * The children a subagent list counts: those not deleted.
     *
     * @param  Builder<self>  $query
     */
    private static function countedChildren(Builder $query): void
    {
        $query->notDeleted();
    }

    /**
     * The agent's subagents that are not deleted, last worked first, as many as its subagent list shows, with what
     * each list item draws.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function subagentListOf(Builder $query, string $agentId): void
    {
        $query
            ->childrenOf($agentId)
            ->notDeleted()
            ->withListItemRelations()
            ->lastWorkedFirst()
            ->limit(self::SUBAGENT_LIST_MAXIMUM);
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
     * A batch of the agents working in the project, which its removal lets go of it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function projectRemovalBatch(Builder $query, string $projectId): void
    {
        $query->workingIn($projectId)->limit(self::PROJECT_REMOVAL_BATCH);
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

    /**
     * The project page's assigned agents: those it lists with the project, unretired, oldest first, with their project
     * and project records.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function assignedListingIn(Builder $query, string $projectId): void
    {
        $query->listedWithProject($projectId)->unretired()->with(['project', 'projectRecords'])->byCreatedAt();
    }

    /**
     * The project page's other agents: those it does not list with the project, unretired, oldest first, with their
     * project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function otherListingOutside(Builder $query, string $projectId): void
    {
        $query->outsideProject($projectId)->unretired()->with('project')->byCreatedAt();
    }

    /**
     * The default inbox the record belongs to.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function defaultInbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class, 'default_inbox_id');
    }

    /**
     * The parent agent the record belongs to.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function parentAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'parent_agent_id');
    }

    /**
     * The project worktrees of the record.
     *
     * @return HasMany<ProjectWorktree, $this>
     */
    public function projectWorktrees(): HasMany
    {
        return $this->hasMany(ProjectWorktree::class, 'agent_id');
    }

    /**
     * The stops of the record.
     *
     * @return HasMany<AgentStop, $this>
     */
    public function stops(): HasMany
    {
        return $this->hasMany(AgentStop::class, 'agent_id');
    }

    /**
     * The tool calls the agent's log keeps, stored under the agent's actor type.
     *
     * @return HasMany<AgentToolCall, $this>
     */
    public function toolCalls(): HasMany
    {
        return $this->hasMany(
            AgentToolCall::class,
            'actor_id',
        )->acrossActors()->where('actor_type', self::storedType());
    }

    /**
     * What the agent did, as entries of its activity, stored under its actor type.
     *
     * @return HasMany<ActivityEntry, $this>
     */
    public function activityEntries(): HasMany
    {
        return $this->hasMany(ActivityEntry::class, 'actor_id')->where('actor_type', self::storedType());
    }

    /**
     * Whether the agent's projects changed again since the change, so they are no longer put back to before it.
     */
    public function hasChangedProjectRevision(AgentProjectChangeData $change): bool
    {
        return $this->project_revision !== $change->revision;
    }

    private function hasUnavailableDispatchProfile(bool $isEnabled, SessionAuthorization $profile): bool
    {
        return $isEnabled && ! $this->canDispatch($profile);
    }

    private function isDispatchUnavailable(bool $isEnabled, SessionAuthorization $profile): bool
    {
        return ! $isEnabled || ! $this->canDispatch($profile);
    }

    /**
     * @return Option<Inbox>
     */
    private function inboxAddressedTo(InboxMemberGroup $members): Option
    {
        $this->loadMissing('inboxMemberships.inbox.memberSet');
        $inboxes = $this->inboxMemberships->map(static fn (InboxMember $membership) => $membership->inbox);

        return Option::fromValue($inboxes->first(static fn (Inbox $inbox) => $inbox->isAddressedTo($members)));
    }

    private function editorInboxOf(EditorBinding $binding): EditorInbox
    {
        return $binding->editorInbox();
    }
}
