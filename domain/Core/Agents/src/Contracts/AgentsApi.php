<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use Domain\Core\Agents;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Dto\SubagentStanding;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Agents\SubagentMessageFilters;
use Domain\Core\Agents\TurnDeliveryFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The agents as other domains reach them.
 *
 * @extends ResourceApi<AgentContract, AgentFilters>
 */
#[Scoped]
#[Bind(Agents\AgentsApi::class)]
interface AgentsApi extends ResourceApi
{
    /**
     * How the agent stands in the inbox while it runs no turn.
     */
    public function statusIn(string $actorId, string $inboxId): AgentStatus;

    /**
     * The starts of agents that fit the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|list<string>
     *
     * @param  AgentStartFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant AgentStartResource> : ($format is Paginated ? LengthAwarePaginator<int, covariant AgentStartResource> : TResult))
     */
    public function findAgentStarts(
        AgentStartFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * The deliveries of waiting messages to agents that fit the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|list<string>
     *
     * @param  TurnDeliveryFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant TurnDeliveryResource> : ($format is Paginated ? LengthAwarePaginator<int, covariant TurnDeliveryResource> : TResult))
     */
    public function findTurnDeliveries(
        TurnDeliveryFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * The newest account the actor may use with the provider. None when no account is available.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    public function newestUsableAccountId(string $actorId, AccountProvider $provider): Option;

    /**
     * Starts a conversation of the acting actor with a new agent on the account.
     *
     * @param  string  $accountId
     * @param  string  $label
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
     * @param  Option<string>  $name  the agent's name, which follows from its number when left out
     * @param  Option<string>  $role  what the agent is there for
     * @return StartedConversationData
     */
    public function startConversation(
        string $accountId,
        string $label,
        string $driver,
        string $model,
        string $effort,
        Option $name = new None(),
        Option $role = new None(),
    ): StartedConversationData;

    /**
     * Puts the agent on the model and the effort, from its next turn on.
     */
    public function update(string $agentId, string $model, string $effort): void;

    /**
     * Lets the agent go on with another account, from its next turn on.
     */
    public function switchAccount(
        string $agentId,
        string $accountId,
        string $model,
        string $effort,
        bool $isHandover = false,
    ): void;

    /**
     * Holds work that waits for an agent running in a place of its own, which its driver is sent at its next hook.
     */
    public function holdNotice(AgentNotice $notice): void;

    /**
     * Holds work for the agent until its next hook, and starts a turn of it when it runs none.
     */
    public function startWith(AgentNotice $notice): void;

    /**
     * Takes back the held work of the source, such as that of a task another agent does now; nothing when the agent was
     * shown it already.
     */
    public function withdrawNotice(string $actorId, string $source): void;

    /**
     * Whether the agent runs in a place of its own, such as a terminal, and is offline.
     */
    public function isAway(string $actorId): bool;

    /**
     * The work agents gave their subagents that fits the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|list<string>
     *
     * @param  AssignmentFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant AgentAssignmentContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant AgentAssignmentContract> : TResult))
     */
    public function findAssignments(
        AssignmentFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Makes the child the subagent of the parent for the work the message holds; a repeated request changes nothing.
     *
     * @param  string  $parentId
     * @param  string  $childId
     * @param  string  $inboxId
     * @param  string  $work
     * @param  AssignmentReceiptData  $receipt  what recognises the request again, and what the child was started on
     */
    public function assignSubagent(
        string $parentId,
        string $childId,
        string $inboxId,
        string $work,
        AssignmentReceiptData $receipt,
    ): void;

    /**
     * How far each of the subagents is, by its id; an agent that is no subagent is left out.
     *
     * @param  list<string>  $agentIds
     * @return array<string, SubagentProgress>
     */
    public function subagentProgressOf(array $agentIds): array;

    /**
     * How every subagent started in the subject and those they started themselves stands, the newest first, read in the
     * same few queries however many there are; one that was dismissed is left out.
     *
     * @param  string  $subject
     * @return list<SubagentStanding>
     */
    public function subagentStandingsUnder(string $subject): array;

    /**
     * What agents and their subagents wrote each other, by its id, in the order of the filters; one whose message was
     * deleted is left out.
     *
     * @param  SubagentMessageFilters  $filters
     * @return array<string, SubagentMessageContent>
     */
    public function findSubagentMessages(SubagentMessageFilters $filters): array;

    /**
     * How far each subagent is that starts, works or waits among those started in the subject and those they started
     * themselves, by its id.
     *
     * @param  string  $subject
     * @return array<string, SubagentProgress>
     */
    public function subagentsAtWorkUnder(string $subject): array;

    /**
     * The newest tools the subagent used and files it changed.
     */
    public function subagentActivityOf(string $agentId): SubagentActivity;

    /**
     * The one tool the subagent used for its work in the request, however long ago; none for a request of another
     * agent.
     *
     * @param  string  $agentId
     * @param  string  $requestId
     * @return Option<DriverRunToolCall>
     */
    public function subagentToolCallOf(string $agentId, string $requestId): Option;

    /**
     * Whether the work the agent was started for as a subagent is over: its inbox was closed, one of the two left it,
     * or the subagent that ran in the driver of another ended.
     */
    public function isWorkOver(string $actorId): bool;

    /**
     * The messages the agent's running turn is about: those it was started with and those it read in its inbox since.
     * None for an agent that runs no turn, and for one in a terminal, where its user may have typed something else.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function messagesOfTurn(string $actorId): array;

    /**
     * Links the record once to the agent that read it; nothing for an actor that is no agent.
     */
    public function linkRecord(RecordReference $record, string $actorId): void;

    /**
     * Writes why the work of an assignment stopped as the subagent's report, once for a run; one that answered already
     * keeps its own answer, unless it stopped in the middle of a turn.
     */
    public function reportStoppedWork(string $assignmentId, string $runId, string $report, bool $isInTurn): void;
}
