<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Agents\Data\AgentProjectSetData;
use App\Agents\Models\ActivityEntry;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentFocus;
use App\Agents\Models\AgentProject;
use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentRunningTool;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStartChoice;
use App\Agents\Models\AgentStop;
use App\Agents\Models\AgentToolCall;
use App\Agents\Models\PendingAgentMessage;
use App\Agents\Support\EditorInbox;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\IsReadOnly;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Models\ProjectWorktree;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Skills\Models\SkillReadEntry;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Messages\Models\Message;
use Carbon\CarbonImmutable;
use Domain\Scripts\Models\Concerns\Api\ScriptEditorRelationApi;
use Domain\Scripts\Resources\ScriptEditorResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * An agent seen as a script editor: the same record, with the bindings that make it the editor of a script.
 *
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
 * @property-read ScriptEditorBinding|null $currentScriptEditorBinding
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
 * @property-read Collection<int, ScriptEditorBinding> $scriptEditorBindings
 * @property-read int|null $script_editor_bindings_count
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
final class ScriptEditor extends Agent implements RootModel
{
    use IsReadOnly;
    use ScriptEditorRelationApi;

    protected $table = 'agents';

    // ----------[ Constructors ]----------

    /**
     * The agent seen as a script editor: the same record, read from what the agent already holds, with no query.
     */
    public static function createForAgent(Agent $agent): self
    {
        return new self()->newFromBuilder($agent->getRawOriginal());
    }

    // ----------[ Getters ]----------

    /**
     * The agent's own relationships, such as its sessions, keep naming it as the agent it is.
     */
    public function getForeignKey(): string
    {
        return 'agent_id';
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ScriptEditorResource
    {
        return ScriptEditorResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * Every binding that made this agent the editor of a script.
     *
     * @return HasMany<ScriptEditorBinding, $this>
     */
    public function scriptEditorBindings(): HasMany
    {
        return $this->hasMany(ScriptEditorBinding::class, 'actor_id')
            ->acrossActors()
            ->where('actor_type', Agent::storedType());
    }

    /**
     * The binding this agent edits through now.
     *
     * @return HasOne<ScriptEditorBinding, $this>
     */
    public function currentScriptEditorBinding(): HasOne
    {
        return $this->scriptEditorBindings()->one()->current();
    }

    // ----------[ Scopes ]----------

    /**
     * The editor the owner edits the script of the source with now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function editingScript(Builder $query, string $source, string $owner): void
    {
        $query->whereHas('currentScriptEditorBinding', static fn (Builder $binding) => $binding->scopes([
            'forSource' => [$source],
            'ofOwner' => [$owner],
        ]));
    }

    /**
     * The running editors whose idle deadline has passed, the one due first first, at most the limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function dueScriptEditor(Builder $query, CarbonImmutable $now, int $limit): void
    {
        $query->whereHas('currentScriptEditorBinding', static fn (Builder $binding) => $binding->scopes([
            'running',
            'dueAt' => [$now],
        ]))
            ->withMin('currentScriptEditorBinding as editor_due_at', 'due_at')
            ->oldest('editor_due_at')
            ->limit($limit);
    }
}
