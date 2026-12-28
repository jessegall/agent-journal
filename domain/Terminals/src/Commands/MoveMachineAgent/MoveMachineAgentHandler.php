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
use Domain\Terminals\Data\MachineMoveData;
use Domain\Terminals\Data\MoveMachineAgentData;
use Domain\Terminals\Dto\MachineRunNotice;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Domain\Terminals\Support\MachineMoveAccess;

/**
 * Keeps the owner-authorized destination while the source finishes its turn.
 */
#[Handles(MoveMachineAgentCommand::class)]
final readonly class MoveMachineAgentHandler extends CommandHandler
{
    public function __construct(
        private MachineMoveAccess $access,
        private AccountProviderRegistry $providers,
        private AgentsApi $agents,
        private LocalAgentAccountChooser $accounts,
    ) {}

    /**
     * The source reservation with its pending move.
     */
    public function handle(MachineAgent $machineAgent, MoveMachineAgentData $data, Actor $actor): MachineAgent
    {
        $chat = TerminalChat::query()->whereKey($machineAgent->terminal_chat_id)->firstOrFail();
        $source = Machine::query()->forActorId($chat->owner_id)->whereKey($machineAgent->machine_id)->firstOrFail();

        $this->access->authorize($actor, $chat->asResource(), $source->asResource(), $data);

        $destination = Machine::query()->connected()->forActorId($source->actor_id)->whereKeyNot($source->id)
            ->where('name', $data->machine)->option()->getOrThrow(MachineRefused::unknown());

        $destination->checkStart($source->actor_id);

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

        $this->agents->holdNotice($notice);

        return $machineAgent;
    }
}
