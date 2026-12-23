<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use Domain\Core\Agents;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Dto\SubagentStanding;
use Domain\Core\Agents\Dto\TurnDeliveryAddress;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\SubagentMessageFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * The agents as other domains reach them.
 *
 * @extends ResourceApi<AgentContract, AgentFilters>
 */
#[Bind(Agents\AgentsApi::class)]
interface AgentsApi extends ResourceApi
{
    /**
     * How the agent stands in the inbox while it runs no turn.
     */
    public function statusIn(string $actorId, string $inboxId): AgentStatus;

    /**
     * The starts that fit the selection, in the order they started.
     *
     * @param  AgentStartFilters  $filters
     * @return list<AgentStartResource>
     */
    public function findAgentStarts(AgentStartFilters $filters): array;

    /**
     * The latest waiting delivery per actor in the inbox. Actors with nothing waiting are omitted.
     *
     * @param  string  $inboxId
     * @param  list<string>  $actorIds
     * @return Collection<string, TurnDeliveryAddress>
     */
    public function findWaitingTurnDeliveries(string $inboxId, array $actorIds): Collection;

    /**
     * The newest account the actor may use with the provider. None when no account is available.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    public function newestUsableAccountId(string $actorId, AccountProvider $provider): Option;

    /**
     * The accounts the actor may use with the provider, the newest first.
     *
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     * @return Collection<int, Account>
     */
    public function accountsFor(string $actorId, AccountProvider $provider): Collection;

    /**
     * Starts a conversation of the acting actor with a new agent on the account.
     *
     * @param  string  $accountId
     * @param  string  $label
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
     * @param  string|Option<string>|null  $name  the agent's name, which follows from its number when left out
     * @param  string|Option<string>|null  $role  what the agent is there for
     * @return StartedConversationData
     */
    public function startConversation(
        string $accountId,
        string $label,
        string $driver,
        string $model,
        string $effort,
        string|Option|null $name = null,
        string|Option|null $role = null,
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
     * The work an earlier request of the parent gave, refused when the request names other work now; none for a new
     * request.
     *
     * @param  string  $parentActorId
     * @param  string  $requestDigest  the digest that recognises the request
     * @param  string  $inputDigest  the digest of the work the request names
     * @return Option<AgentAssignmentContract>
     */
    public function previousAssignment(string $parentActorId, string $requestDigest, string $inputDigest): Option;

    /**
     * Makes the child the subagent of the parent for the work the message holds; a repeated request changes nothing.
     *
     * @param  string  $parentId
     * @param  string  $childId
     * @param  string  $inboxId
     * @param  string  $work
     * @param  string  $subject  what the parent was working on then
     * @param  string  $requestDigest  the digest that recognises the request
     * @param  string  $inputDigest  the digest of the work the request names
     */
    public function assignSubagent(
        string $parentId,
        string $childId,
        string $inboxId,
        string $work,
        string $subject,
        string $requestDigest,
        string $inputDigest,
        string $provider,
        string $model,
        string $effort,
        string $workspaceMode,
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
     * The actors of the agents above a native subagent, the nearest first, up to the one whose driver started them all;
     * empty for any other agent.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function nativeGiversOf(string $actorId): array;

    /**
     * Links the record to each of these actors that is an agent, which read it or was given it, once.
     */
    public function linkRecord(RecordReference $record, string ...$actorIds): void;

    /**
     * Writes why the work of an assignment stopped as the subagent's report, once for a run; one that answered already
     * keeps its own answer, unless it stopped in the middle of a turn.
     */
    public function reportStoppedWork(string $assignmentId, string $runId, string $report, bool $isInTurn): void;
}
