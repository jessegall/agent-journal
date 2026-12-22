<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Data\AgentStartsData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStatus;
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Dto\SubagentProgress;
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
     * The agents that get ready for the first time in the inbox or could not start, as a page shows them; none when there
     * is nothing to show.
     *
     * @param  string  $inboxId
     * @return Option<AgentStartsData>
     */
    public function startsIn(string $inboxId): Option;

    /**
     * The newest active chat of the agent with a user; none for one that only writes with agents, such as a subagent.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function userChatOf(string $actorId): Option;

    /**
     * Whether the actor may change the agent's settings: its owner or an agent working for that owner.
     */
    public function mayChange(string $agentId, Actor $actor): bool;

    /**
     * The actor id of the person the actor works for: an agent's owner, or the actor itself.
     */
    public function ownerIdOf(Actor $actor): string;

    /**
     * The accounts of the provider the actor may start an agent on, the newest first: for an agent its own account and
     * those every user in its chat may use.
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
    ): void;

    /**
     * How far each of the subagents is, by its id; an agent that is no subagent is left out.
     *
     * @param  list<string>  $agentIds
     * @return array<string, SubagentProgress>
     */
    public function subagentProgressOf(array $agentIds): array;

    /**
     * The events that can change the progress shown for a subagent.
     *
     * @return list<class-string<BusMessage>>
     */
    public function subagentProgressSignals(): array;

    /**
     * What agents and their subagents wrote each other, by its id; one whose message was deleted is left out.
     *
     * @param  list<string>  $ids
     * @return array<string, SubagentMessageContent>
     */
    public function subagentMessagesOf(array $ids): array;

    /**
     * What the subagent and the agent that started it wrote each other, by its id, the first written first; one whose
     * message was deleted is left out.
     *
     * @param  string  $agentId
     * @return array<string, SubagentMessageContent>
     */
    public function conversationWithSubagent(string $agentId): array;

    /**
     * Whether the inbox is the one an agent gave a subagent its work in.
     */
    public function isInboxOfWork(string $inboxId): bool;

    /**
     * The newest tools the subagent used and files it changed.
     */
    public function subagentActivityOf(string $agentId): SubagentActivity;

    /**
     * Whether the work the agent was started for as a subagent is over: its inbox was closed, or one of the two left it.
     */
    public function isWorkOver(string $actorId): bool;

    /**
     * Links the record to each of these actors that is an agent, which read it or was given it, once.
     */
    public function linkRecord(RecordReference $record, string ...$actorIds): void;
}
