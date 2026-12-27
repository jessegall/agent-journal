<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Chat\Contracts\ChatMachineStarter;
use Domain\Chat\Dto\ChatMachineStart;
use Domain\Terminals\Commands\PrepareMachineChat\PrepareMachineChatCommand;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\Machine;
use Override;

/**
 * Offers a viewer's connected machines for a new conversation.
 */
final readonly class TerminalChatMachines implements ChatMachineStarter
{
    public function __construct(private CurrentActor $current, private CommandBus $commands) {}

    #[Override]
    public function offers(): array
    {
        $actor = $this->current->actor();
        $machines = Machine::query()->takingWork()->forActor($actor)->orderBy('name')->limit(40)->get();

        return $machines->map(static fn (Machine $machine): string => $machine->name->get())->values()->all();
    }

    #[Override]
    public function prepare(ChatMachineStart $start): void
    {
        $actor = $this->current->actor();

        $machine = Machine::query()->connected()->forActor($actor)->where('name', $start->machine)
            ->option()->getOrThrow(MachineRefused::unknown());

        $this->commands->dispatch(new PrepareMachineChatCommand($machine->id, $start));
    }
}
