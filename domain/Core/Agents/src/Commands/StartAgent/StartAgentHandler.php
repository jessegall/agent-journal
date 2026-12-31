<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\FamilyLink;
use Domain\Core\Agents\Dto\ObservedInRun;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Jobs\RecordNativeAgentTurn;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\AgentStartPlanner;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Generator;
use Spatie\LaravelData\Optional;

#[Handles(StartAgentCommand::class)]
final readonly class StartAgentHandler extends CommandHandler
{
    public function __construct(
        private AgentStartPlanner $planner,
        private CommandBus $commands,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Has the driver of the place decide on the start, opens the agent or keeps the one there is, gives a new one what
     * was chosen for it, and has the driver hand the work over.
     *
     * @param  StartAgentCommand  $command
     * @param  Actor  $actor
     * @param  Option<Agent>  $agent
     * @param  Option<Agent>  $host  the agent whose program started this one
     * @return Generator<int, BusMessage, mixed, StartedAgent>
     */
    public function handle(
        StartAgentCommand $command,
        Actor $actor,
        Option $agent = new None(),
        Option $host = new None(),
    ): Generator {
        $existing = $agent->map(static fn (Agent $found): AgentContract => $found->asResource());
        $driver = $this->planner->driverFor($command->place);

        $hosted = $host->map(static fn (Agent $found): AgentContract => $found->asResource());
        $data = $command->data;
        $request = new AgentStartRequest($actor, $command->place, $data, $existing, $hosted);

        if ($data instanceof NewAgentData) {
            $data = $this->planner->choose($driver, $request, $data, $command->otherwise);
            $request = new AgentStartRequest($actor, $command->place, $data, $existing, $hosted);
        }

        $plan = $this->planner->plan($driver, $request, $agent);

        if ($command->data instanceof NativeSubagentData) {
            $registered = yield from $this->register($command->data, $plan, $host->get());

            return yield from $driver->start($plan, $registered);
        }

        $started = $this->startedAgent($data, $actor, $plan, $existing);

        foreach ($command->setup as $setup) {
            $setup->applyTo($started->conversation());
        }

        return yield from $driver->start($plan, $started);
    }

    /**
     * The agent the program of the host started, under that host and for the same user. It runs the model that was asked
     * for when its program has that, or else that of the host, with the effort of the host.
     *
     * @param  NativeSubagentData  $report
     * @param  PreparedAgentStart  $plan
     * @param  Agent  $host
     * @return Generator<int, RecordNativeAgentTurn, mixed, StartedAgent>
     */
    private function register(NativeSubagentData $report, PreparedAgentStart $plan, Agent $host): Generator
    {
        $seen = $plan->detailsFor(ObservedInRun::class);
        $role = $report->name->getOrElse(Optional::create());

        $model = $host->modelFor($report);

        $data = CreateAgentData::new($plan->driver, $model->key(), $host->effort->key(), role: $role);
        $child = Agent::create($host->account, $data, $host->owner_actor_id);

        $child->linkTo($host, FamilyLink::native($seen->run, $report));

        $occurrence = $child->addNativeOccurrence($host, $seen->run, $seen->change);

        yield RecordNativeAgentTurn::forOccurrence($child, $occurrence);

        return new StartedAgent($child->asResource());
    }

    /**
     * A new agent on the program and account of the plan, and the inbox it shares with the one who starts it.
     */
    private function open(Actor $actor, NewAgentData $data, PreparedAgentStart $plan): StartedAgent
    {
        $role = $data->role->getOrElse(Optional::create());
        $values = CreateAgentData::new($plan->driver, $data->model, $data->effort, role: $role);
        $create = new CreateAgentCommand($plan->accountId, $values, isPartOfStart: true);
        $agent = $this->commands->dispatch($create);
        $owner = $this->actors->actorOf($agent->ownerActorId->get());
        $inbox = $this->inboxes->createFor($owner, $data->label, [$actor, $agent]);

        $conversation = new StartedConversationData($agent->actorId, $inbox, $plan->placement);

        return new StartedAgent($agent, opened: new Some($conversation));
    }

    /**
     * The agent that starts, new or existing.
     *
     * @param  NewAgentData|ResumeAgentData|NativeSubagentData  $data
     * @param  Actor  $actor
     * @param  PreparedAgentStart  $plan
     * @param  Option<AgentResource>  $existing
     * @return StartedAgent
     */
    private function startedAgent(
        NewAgentData|ResumeAgentData|NativeSubagentData $data,
        Actor $actor,
        PreparedAgentStart $plan,
        Option $existing = new None(),
    ): StartedAgent
    {
        if ($data instanceof NewAgentData) {
            return $this->open($actor, $data, $plan);
        }

        return new StartedAgent($existing->get());
    }
}
