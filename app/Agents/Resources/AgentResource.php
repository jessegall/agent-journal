<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentFocus;
use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentRunningTool;
use App\Agents\Models\AgentSession;
use App\Agents\Models\AgentStartChoice;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxMemberResource;
use App\Inboxes\Resources\InboxResource;
use App\Messages\Resources\MessageResource;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Projects\Resources\ProjectWorktreeResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Resources\SkillReadEntryResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
class AgentResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, ActivityEntryResource>  $activityEntries
     * @param  Collection<int, AgentResource>  $children
     * @param  RelatedResource<InboxResource>  $defaultInbox
     * @param  RelatedResource<AgentFocusResource>  $focus
     * @param  Collection<int, InboxMemberResource>  $inboxMemberships
     * @param  Collection<int, MessageResource>  $inboxMessages
     * @param  RelatedResource<AgentSessionResource>  $latestSession
     * @param  RelatedResource<AgentSessionResource>  $liveSession
     * @param  RelatedResource<AgentRestartResource>  $openRestart
     * @param  RelatedResource<AgentResource>  $parentAgent
     * @param  RelatedResource<ProjectResource>  $project
     * @param  Collection<int, AgentProjectResource>  $projectRecords
     * @param  Collection<int, ProjectWorktreeResource>  $projectWorktrees
     * @param  Collection<int, AgentRestartResource>  $restarts
     * @param  Collection<int, AgentSessionResource>  $runningSessions
     * @param  RelatedResource<AgentRunningToolResource>  $runningTool
     * @param  Collection<int, SkillReadEntryResource>  $skillReads
     * @param  RelatedResource<AgentStartChoiceResource>  $startChoice
     * @param  Collection<int, AgentStopResource>  $stops
     * @param  Collection<int, AgentToolCallResource>  $toolCalls
     * @param  Collection<int, PendingAgentMessageResource>  $waitingMessages
     */
    public function __construct(
        public readonly string $name,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly StartProfileKey|null $profileKey,
        public readonly WorkspaceMode|null $workspaceMode,
        public readonly int $workspaceRevision,
        public readonly int $projectRevision,
        public readonly CarbonImmutable|null $retiredAt,
        public readonly int $runtimeGeneration,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(ActivityEntryResource::class)]
        public readonly Collection $activityEntries = new Collection(),
        #[DataCollectionOf(AgentResource::class)]
        public readonly Collection $children = new Collection(),
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $defaultInbox = new RelatedResource(),
        #[RelatedResourceOf(AgentFocus::class)]
        public readonly RelatedResource $focus = new RelatedResource(),
        #[DataCollectionOf(InboxMemberResource::class)]
        public readonly Collection $inboxMemberships = new Collection(),
        #[DataCollectionOf(MessageResource::class)]
        public readonly Collection $inboxMessages = new Collection(),
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $latestSession = new RelatedResource(),
        #[RelatedResourceOf(AgentSession::class)]
        public readonly RelatedResource $liveSession = new RelatedResource(),
        #[RelatedResourceOf(AgentRestart::class)]
        public readonly RelatedResource $openRestart = new RelatedResource(),
        #[RelatedResourceOf(Agent::class)]
        public readonly RelatedResource $parentAgent = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[DataCollectionOf(AgentProjectResource::class)]
        public readonly Collection $projectRecords = new Collection(),
        #[DataCollectionOf(ProjectWorktreeResource::class)]
        public readonly Collection $projectWorktrees = new Collection(),
        #[DataCollectionOf(AgentRestartResource::class)]
        public readonly Collection $restarts = new Collection(),
        #[DataCollectionOf(AgentSessionResource::class)]
        public readonly Collection $runningSessions = new Collection(),
        #[RelatedResourceOf(AgentRunningTool::class)]
        public readonly RelatedResource $runningTool = new RelatedResource(),
        #[DataCollectionOf(SkillReadEntryResource::class)]
        public readonly Collection $skillReads = new Collection(),
        #[RelatedResourceOf(AgentStartChoice::class)]
        public readonly RelatedResource $startChoice = new RelatedResource(),
        #[DataCollectionOf(AgentStopResource::class)]
        public readonly Collection $stops = new Collection(),
        #[DataCollectionOf(AgentToolCallResource::class)]
        public readonly Collection $toolCalls = new Collection(),
        #[DataCollectionOf(PendingAgentMessageResource::class)]
        public readonly Collection $waitingMessages = new Collection(),
    ) {}
}
