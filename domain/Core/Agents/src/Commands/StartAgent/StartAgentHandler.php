<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Models\Agent;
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
     * @return Generator<int, BusMessage, mixed, StartedAgent>
     */
    public function handle(StartAgentCommand $command, Actor $actor, Option $agent = new None()): Generator
    {
        $existing = $agent->map(static fn (Agent $found): AgentContract => $found->asResource());
        $driver = $this->planner->driverFor($command->place);
        $request = new AgentStartRequest($actor, $command->place, $command->data, $existing);
        $plan = $this->planner->plan($driver, $request, $agent);

        $started = $command->data instanceof NewAgentData
            ? $this->open($actor, $command->data, $plan)
            : new StartedAgent($existing->get());

        foreach ($command->setup as $setup) {
            $setup->applyTo($started->conversation());
        }

        return yield from $driver->start($plan, $started);
    }

    /**
     * A new agent on the program and account of the plan, and the inbox it shares with the one who starts it.
     */
    private function open(Actor $actor, NewAgentData $data, PreparedAgentStart $plan): StartedAgent
    {
        $role = $data->role->getOrElse(Optional::create());
        $values = CreateAgentData::new($plan->driver, $data->model, $data->effort, role: $role);
        $agent = $this->commands->dispatch(new CreateAgentCommand($plan->accountId, $values));
        $owner = $this->actors->actorOf($agent->ownerActorId->get());
        $inbox = $this->inboxes->createFor($owner, $data->label, [$actor, $agent]);

        return new StartedAgent($agent, opened: new Some(new StartedConversationData($agent->actorId, $inbox)));
    }
}
