<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Contracts\ChatMachineStarter;
use Domain\Chat\Data\ChatMachineData;
use Domain\Chat\Dto\ChatMachineStart;
use Domain\Terminals\Commands\PrepareMachineChat\PrepareMachineChatCommand;
use Domain\Terminals\Enums\MachineStatus;
use Domain\Terminals\Events\MachineEvent;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\Machine;
use Override;

/**
 * Offers a viewer's connected machines for a new conversation.
 */
#[ReloadSignal(MachineEvent::class)]
final readonly class TerminalChatMachines implements ChatMachineStarter
{
    /**
     * The most machines the menu lists.
     */
    private const int MACHINE_LIMIT = 40;

    public function __construct(private CurrentActor $current, private CommandBus $commands) {}

    #[Override]
    public function offers(): array
    {
        $machines = Machine::query()->connected()->forActor($this->current->actor())
            ->orderBy('name')->limit(self::MACHINE_LIMIT)->get();

        return $machines->map(self::offerOf(...))->values()->all();
    }

    #[Override]
    public function prepare(ChatMachineStart $start): void
    {
        $actor = $this->current->actor();

        $machine = Machine::query()->connected()->forActor($actor)->where('name', $start->machine)
            ->option()->getOrThrow(MachineRefused::unknown());

        $this->commands->dispatch(new PrepareMachineChatCommand($machine->id, $start));
    }

    /**
     * The machine with the programs it has, and its state when that keeps it from taking a chat.
     */
    private static function offerOf(Machine $machine): ChatMachineData
    {
        $status = $machine->status();

        return ChatMachineData::from([
            'name' => $machine->name->get(),
            'drivers' => $machine->drivers,
            'reason' => Option::when($status->isNot(MachineStatus::Online), $status->label(...)),
        ]);
    }
}
