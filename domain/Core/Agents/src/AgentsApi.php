<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Drivers\Contracts\AgentNotice;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\States\KnownFrameReader;
use App\Http\Data\ReaderSettingData;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\AgentReaderData;
use Domain\Core\Agents\Data\AssignmentData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\WaitingState;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Agents domain.
 */
final readonly class AgentsApi implements DomainApi
{
    /**
     * The name of the query value that holds the page of a list of subagents.
     */
    public const string CHILDREN_PAGE = 'children';

    public function __construct(
        private CommandBus $commands,
        private KnownFrameReader $frames,
        private ActorResolver $actors,
    ) {}

    // ----------[ Reads ]----------

    /**
     * What the actor's newest wait waits for, from the waits on its stack; none while it waits for nothing.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function waitOf(string $actorId): Option
    {
        $actor = $this->actors->actorOf($actorId);

        foreach ($this->frames->statesOf($actor) as $state) {
            if ($state instanceof WaitingState) {
                return new Some($state->title);
            }
        }

        return None::create();
    }

    /**
     * Finds the agent with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<AgentResource>
     */
    public function find(string $id): Option
    {
        return Agent::findById($id)->map(static fn (Agent $agent): AgentResource => $agent->asResource());
    }

    /**
     * Whether the agent works on a local account, in a terminal on a user's own machine.
     */
    public function isLocal(string $agentId): bool
    {
        $agent = Agent::query()->findOrFail($agentId);

        return $agent->isLocal();
    }

    /**
     * Returns the agent with the id, and fails when there is none.
     */
    public function findOrFail(string $id): AgentResource
    {
        return Agent::query()->findOrFail($id)->asResource();
    }

    /**
     * Finds the agent of the actor, if there is one.
     *
     * @param  Actor  $actor
     * @return Option<AgentResource>
     */
    public function forActor(Actor $actor): Option
    {
        return Agent::query()
            ->forActor($actor)
            ->option()
            ->map(static fn (Agent $agent): AgentResource => $agent->asResource());
    }

    /**
     * The record forActor() finds; refused as not found when there is none.
     */
    public function forActorOrFail(Actor $actor): AgentResource
    {
        return Agent::query()->forActor($actor)->firstOrFail()->asResource();
    }

    /**
     * The newest agent among these actors, the one a chat with several agents shows; none when no actor is an agent.
     *
     * @param  list<string>  $actorIds
     * @return Option<AgentResource>
     */
    public function newestOfActorIds(array $actorIds): Option
    {
        return Agent::query()
            ->forActorIds($actorIds)
            ->newestNumberFirst()
            ->option()
            ->map(static fn (Agent $agent): AgentResource => $agent->asResource());
    }

    /**
     * The agents that are the profiles of these actors.
     *
     * @param  list<string>  $actorIds
     * @return Collection<int, AgentResource>
     */
    public function forActorIds(array $actorIds): Collection
    {
        return Agent::query()
            ->forActorIds($actorIds)
            ->get()
            ->load('account')
            ->map(static fn (Agent $agent): AgentResource => $agent->asResource());
    }

    /**
     * Whether the actor is an agent.
     */
    /**
     * The actor id of every agent.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        return Agent::query()->pluck('actor_id')->values()->all();
    }

    /**
     * Whether the actor is an agent.
     */
    public function isAgent(string $actorId): bool
    {
        return Agent::query()->forActorIds([$actorId])->exists();
    }

    // ----------[ Writes ]----------
    /**
     * Creates the agent for an actor.
     *
     * @param  Actor  $participant
     * @param  string  $accountId
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  string  $effort
     * @param  string|Optional  $name
     */
    public function create(
        Actor $participant,
        string $accountId,
        string $driver,
        string $model,
        string $effort,
        string|Optional $name = new Optional(),
    ): AgentResource {
        $data = CreateAgentData::of($name, $driver, $model, $effort);

        return $this->commands->dispatch(new CreateAgentCommand($participant->getKey(), $accountId, $data));
    }

    /**
     * Starts a conversation of the acting actor with a new agent on the account, on the driver, model and effort given,
     * and gives back the agent's actor and their inbox.
     *
     * @param  string  $accountId
     * @param  string  $label
     * @param  class-string<Driver>|string  $driver  the driver's class or key
     * @param  string  $model
     * @param  string  $effort
     * @param  string|Optional  $name
     * @return StartedConversationData
     */
    public function startConversation(
        string $accountId,
        string $label,
        string $driver,
        string $model,
        string $effort,
        string|Optional $name = new Optional(),
    ): StartedConversationData {
        $agent = CreateAgentData::of($name, $driver, $model, $effort);
        $data = StartConversationData::from(['label' => $label, 'agent' => $agent]);

        return $this->commands->dispatch(new StartConversationCommand($accountId, $data));
    }

    /**
     * The agent's model and effort as dropdowns, each value with the address that sets it.
     *
     * @param  string  $agentId
     * @return list<ReaderSettingData>
     */
    public function settings(string $agentId): array
    {
        $agent = Agent::query()->findOrFail($agentId);

        return AgentReaderData::settingsOf($agent);
    }

    /**
     * Updates the agent.
     */
    public function update(
        string $agentId,
        string|Optional $name = new Optional(),
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
    ): AgentResource {
        $data = UpdateAgentData::from(['name' => $name, 'model' => $model, 'effort' => $effort]);

        return $this->commands->dispatch(new UpdateAgentCommand($agentId, $data));
    }

    /**
     * Lets the agent go on with another account, from its next turn on.
     */
    public function switchAccount(
        string $agentId,
        string $accountId,
        string $model,
        string $effort,
        bool $isHandover = false,
    ): AgentResource {
        $data = SwitchAgentAccountData::from(['model' => $model, 'effort' => $effort, 'isHandover' => $isHandover]);

        return $this->commands->dispatch(new SwitchAgentAccountCommand($agentId, $accountId, $data));
    }

    /**
     * Holds work that waits for an agent running in a place of its own, which its program is sent at its next hook.
     */
    public function holdNotice(AgentNotice $notice): void
    {
        $data = HoldAgentNoticeData::from([
            'source' => $notice->source(),
            'text' => $notice->text(),
            'inboxId' => $notice->messageInboxId()->getOrElse(null),
        ]);

        $this->commands->dispatch(new HoldAgentNoticeCommand($notice->actorId(), $data));
    }

    /**
     * One page of the subagents started in the subject, the newest first; a page past the last gives the last page.
     *
     * @param  string  $subject
     * @param  int  $size
     * @return LengthAwarePaginator<int, Agent>
     */
    public function subagents(string $subject, int $size): LengthAwarePaginator
    {
        $page = Agent::query()
            ->inSubject($subject)
            ->newestNumberFirst()
            ->paginate($size, pageName: self::CHILDREN_PAGE);

        $lastPage = $page->lastPage();

        if ($page->currentPage() <= $lastPage) {
            return $page;
        }

        return Agent::query()
            ->inSubject($subject)
            ->newestNumberFirst()
            ->paginate($size, pageName: self::CHILDREN_PAGE, page: $lastPage);
    }

    /**
     * The receipt the parent got for the same request before, refused when its key now names other work; none for a
     * new request.
     *
     * @param  string  $parentActorId
     * @param  RunOrigin  $origin  the run the request comes from
     * @param  string  $target  the profile the work is for
     * @param  string  $name
     * @param  string  $work
     * @param  string  $mode
     * @param  Option<string>  $key  the key the parent gave the request; none to know it by its values
     * @return Option<AgentAssignmentResource>
     */
    public function previousAssignment(
        string $parentActorId,
        RunOrigin $origin,
        string $target,
        string $name,
        string $work,
        string $mode,
        Option $key = new None(),
    ): Option {
        $request = AssignmentData::forRequest($origin, $target, $name, $work, $mode, $key);
        $parent = Agent::query()->forActorId($parentActorId)->option();
        $receipt = $request->receipt;

        $earlier = $parent->flatMap(static fn (Agent $agent): Option => AgentAssignment::query()
            ->forParent($agent)
            ->forRequest($receipt->requestDigest)
            ->option());

        foreach ($earlier as $assignment) {
            return Some::create($assignment->recall($receipt)->asResource());
        }

        return None::create();
    }

    /**
     * Makes the child agent the journal subagent of the parent for the work, and gives back the receipt; a repeated
     * request gives back the first receipt.
     *
     * @param  string  $parentActorId
     * @param  string  $childActorId
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  RunOrigin  $origin  the run the request comes from
     * @param  string  $target  the profile the work is for
     * @param  string  $name
     * @param  string  $work
     * @param  string  $mode
     * @param  Option<string>  $key  the key the parent gave the request; none to know it by its values
     * @return AgentAssignmentResource
     */
    public function assignSubagent(
        string $parentActorId,
        string $childActorId,
        string $inboxId,
        string $messageId,
        RunOrigin $origin,
        string $target,
        string $name,
        string $work,
        string $mode,
        Option $key = new None(),
    ): AgentAssignmentResource {
        $data = AssignmentData::forRequest($origin, $target, $name, $work, $mode, $key);
        $command = new AssignSubagentCommand($parentActorId, $childActorId, $inboxId, $messageId, $data);

        return $this->commands->dispatch($command);
    }

    /**
     * Deletes the agent; one a run keeps busy is refused.
     */
    public function delete(string $agentId): void
    {
        $data = DeleteAgentData::from([]);

        $this->commands->dispatch(new DeleteAgentCommand($agentId, $data));
    }
}
