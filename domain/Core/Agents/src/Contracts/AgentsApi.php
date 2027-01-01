<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Enums\StoppedWork;
use Domain\Core\Agents;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Agents\Resources\WorkMessageResource;
use Domain\Core\Agents\TurnDeliveryFilters;
use Domain\Core\Agents\WorkMessageFilters;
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
     * The starts of agents that fit the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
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
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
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
     * Starts a new agent at the place, in a conversation with the acting actor.
     *
     * @param  AgentPlace  $place
     * @param  AgentChoice  $choice  what it runs on, and what it may run on instead without usage left
     * @param  string  $label  what the conversation is called
     * @param  Option<string>  $accountId  none lets the place choose one of those on offer
     * @param  Option<string>  $role  what it is there for, such as Code reviewer
     * @param  Option<AgentSetup>  $setup  what it is given before its driver takes it up
     * @param  Option<bool>  $isChildAgent  true only for a child agent that its parent dispatches
     * @return StartedAgent
     */
    public function start(
        AgentPlace $place,
        AgentChoice $choice,
        string $label,
        Option $accountId = new None(),
        Option $role = new None(),
        Option $setup = new None(),
        Option $isChildAgent = new None(),
    ): StartedAgent;

    /**
     * Lets an agent go on at the place, with the settings it has, in the inbox.
     */
    public function resume(AgentPlace $place, string $agentId, string $inboxId): StartedAgent;

    /**
     * Puts the agent on the model and the effort, from its next turn on.
     */
    public function update(string $agentId, string $model, string $effort): void;

    /**
     * Lets the agent go on with another account, from its next turn on. One whose program stays open between turns goes on
     * with it once that program starts again.
     */
    public function switchAccount(
        string $agentId,
        string $accountId,
        string $model,
        string $effort,
        bool $isHandover = false,
    ): void;

    /**
     * Puts the agent on the account that was chosen while its program was open; nothing without one.
     */
    public function takeChosenAccount(string $agentId): void;

    /**
     * Puts the agent back on the account it had before the chosen one; nothing once a turn ran on that.
     */
    public function returnToAccount(string $agentId): void;

    /**
     * Stops the turn the agent works on, as its Stop button does; refused for who may not stop it. Paused work may
     * start the agent again, ended work waits until it is asked for.
     */
    public function stop(string $agentId, StoppedWork $work = StoppedWork::Ended): void;

    /**
     * Notes that agents below the actor ended with its program, so they go on when it does.
     *
     * @param  string  $actorId
     * @param  list<string>  $actorIds
     */
    public function noteStoppedWith(string $actorId, array $actorIds): void;

    /**
     * Has the actor go on after a stop, with those that stopped with it.
     */
    public function goOnAfterStop(string $actorId): void;

    /**
     * Tries again what waits for the agent in the chat after a start that failed, as the Try again button there does,
     * and gives whether anything waited; refused for who may not write in the chat.
     */
    public function tryStartAgain(string $actorId, string $inboxId): bool;

    /**
     * Cleans up after a child agent as the journal does, when these loose files may be lost.
     *
     * @param  string  $agentId
     * @param  list<string>  $lostFiles
     * @return void
     *
     * @throws CleanUpRefused while something keeps it
     */
    public function retire(string $agentId, array $lostFiles = []): void;

    /**
     * Takes back the notices of these sources that still wait for the agent.
     *
     * @param  string  $actorId
     * @param  list<string>  $sources
     */
    public function withdrawNotices(string $actorId, array $sources): void;

    /**
     * The work agents gave their child agents that fits the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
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
     * Gives the child the work of the parent that the message holds; a repeated request changes nothing.
     *
     * @param  string  $parentId
     * @param  string  $childId
     * @param  string  $inboxId
     * @param  string  $work
     * @param  string  $subject  what the parent was working on when it asked
     * @param  string  $requestDigest  the digest that recognises the request when it is made again
     * @param  string  $inputDigest  the digest of what the request asks for
     * @param  string  $provider  whose agent the child was started as
     * @param  string  $model
     * @param  string  $effort
     * @param  string  $workspaceMode  where it was to work, such as in a copy of its own
     * @param  Option<string>  $placement  why it went to the machine it is on
     * @param  Option<RecordReference>  $about  the record the work is about, which pauses the brief while it waits
     * @param  Option<int>  $aboutRevision  how often the holder of that record had changed
     */
    public function assign(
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
        Option $placement = new None(),
        Option $about = new None(),
        Option $aboutRevision = new None(),
    ): void;

    /**
     * Takes the record the acting agent worked on as its whole report on the brief about it.
     *
     * @param  string  $briefId  the assignment
     * @param  RecordReference  $result  the record the brief is about
     * @param  int  $holderRevision  how often its holder had changed
     */
    public function completeBrief(
        string $briefId,
        RecordReference $result,
        int $holderRevision,
    ): void;

    /**
     * What agents and their child agents wrote each other that fits the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  WorkMessageFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant WorkMessageResource> : ($format is Paginated ? LengthAwarePaginator<int, covariant WorkMessageResource> : TResult))
     */
    public function findWorkMessages(
        WorkMessageFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;

    /**
     * Links the record once to the agent that read it; nothing for an actor that is no agent.
     */
    public function linkRecord(RecordReference $record, string $actorId): void;

    /**
     * Has one agent find a record the actor or an agent below it has, and read one only its viewers read; refused for
     * any other record and for an id no agent has.
     */
    public function shareRecord(RecordReference $record, string $agentActorId): void;

    /**
     * Gives a record of the actor, or of an agent below it, to another agent; refused for any other record and for an
     * id no agent has.
     */
    public function handOverRecord(RecordReference $record, string $agentActorId): void;

    /**
     * Takes a record back from the agent it was shared with; nothing happens to one that is not shared with it.
     */
    public function endRecordShare(RecordReference $record, string $agentActorId): void;

    /**
     * Writes why the work of an assignment stopped as the child agent's report, once for a run; one that answered
     * already keeps its own answer, unless it stopped in the middle of a turn.
     */
    public function reportStoppedWork(string $assignmentId, string $runId, string $report, bool $isInTurn): void;

    /**
     * Shows in the inbox why the agent could not go on there, until it starts again.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  string  $reason
     * @param  Option<StartStep>  $step  the step it failed at; none when no step is known
     * @return void
     */
    public function reportFailedStart(
        string $actorId,
        string $inboxId,
        string $reason,
        Option $step = new None(),
    ): void;

    /**
     * Shows in the inbox that the first start of the agent waits for a program on a machine of its user.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @param  Option<string>  $machine  what the user calls the machine
     * @return void
     */
    public function awaitMachineStart(string $actorId, string $inboxId, Option $machine = new None()): void;

    /**
     * Notifies the agent above that the provider of the agent has no room, and when the next try is.
     */
    public function tellOfAgentWithoutRoom(string $actorId, string $reason): void;

    /**
     * Shows in the inbox that the start of the agent is at this step now; its time to begin runs once no step is a wait.
     */
    public function recordStartStep(string $actorId, string $inboxId, StartStep $step): void;

    /**
     * Says that one turn of the agent goes on with another model of its account, as its provider does not answer; what the
     * agent itself is set to stays.
     */
    public function moveBusyTurn(string $agentId, string $inboxId, string $model, string $next): void;

    /**
     * Offers each of the agents that has nothing to do its next goal, the model of the least reach first.
     *
     * @param  list<string>  $actorIds  the agents that may have a goal waiting
     */
    public function handOutGoals(array $actorIds): void;

    /**
     * Pauses the briefs about the record while its goal waits, or has them go on.
     */
    public function goalPauseChanged(RecordReference $record): void;

    /**
     * Offers work of a record that became free to the agents that can take it, and says so when none ever can.
     */
    public function freeGoalsChanged(RecordReference $record): void;
}
