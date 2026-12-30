<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\MoveMachineAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Terminals\Data\MachineMoveData;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Dto\MachineRunNotice;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Domain\Terminals\Support\MachineMoveAccess;
use Domain\Terminals\Support\MachineStartCheck;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Keeps the owner-authorized destination while the source finishes its turn.
 */
#[Handles(MoveMachineAgentCommand::class)]
final readonly class MoveMachineAgentHandler extends CommandHandler
{
    public function __construct(
        private MachineMoveAccess $access,
        private MachinesApi $machines,
        private MachineStartCheck $check,
        private AccountProviderRegistry $providers,
        private AgentsApi $agents,
        private LocalAgentAccountChooser $accounts,
        private Dispatcher $events,
    ) {}

    /**
     * The source reservation with its pending move.
     */
    public function handle(MachineAgent $machineAgent, MoveMachineAgentData $data, Actor $actor): MachineAgent
    {
        $chat = TerminalChat::query()->whereKey($machineAgent->terminal_chat_id)->firstOrFail();
        $ownedFilters = MachineFilters::forUser($chat->owner_id)->only($machineAgent->machine_id);
        $found = $this->machines->findFirst($ownedFilters);
        $source = $found->getOrThrow(MachineStartRefused::unknown());

        $this->access->authorize($actor, $chat->asResource(), $source, $data);

        $connectedFilters = MachineFilters::forUser($source->actorId)->connected();
        $othersFilters = $connectedFilters->except($source->id)->named($data->machine)->withRoom();
        $other = $this->machines->findFirst($othersFilters);
        $destination = $other->getOrThrow(MachineStartRefused::unknown());

        $this->check->assertMayStart($destination, $source->actorId);

        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $provider = $this->providers->of($machineAgent->startData()->driver);

        $this->accounts->idOnMachine($chat->owner_id, $provider, new Some($agent->accountId));

        $move = MachineMoveData::from([
            'destinationId' => $destination->id,
            'requestedAt' => now()->toIso8601String(),
            'useSavedSnapshot' => $data->useSavedSnapshot,
        ]);

        $machineAgent->requestMove($move);

        $message = __('terminals.machines.move_notice', ['machine' => $data->machine]);
        $key = 'machine-move:'.$machineAgent->id;
        $notice = new MachineRunNotice($chat->agent_actor_id, $key, $message);

        $this->events->dispatch(TerminalNewsReported::ofNotice($notice));

        return $machineAgent;
    }
}
