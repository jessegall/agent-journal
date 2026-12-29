<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\MachineFilters;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Contracts\ChatMachineSource;
use Domain\Chat\Data\ChatMachineData;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\Events\MachineEvent;
use Override;

/**
 * Offers a viewer's connected machines for a new conversation, and the account its agent works on there.
 */
#[ReloadSignal(MachineEvent::class)]
final readonly class TerminalChatMachines implements ChatMachineSource
{
    /**
     * The most machines the menu lists.
     */
    private const int MACHINE_LIMIT = 40;

    public function __construct(
        private CurrentActor $current,
        private LocalAgentAccountChooser $accounts,
        private MachinesApi $machines,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function offers(): array
    {
        $viewer = $this->current->actor()->actorId();
        $filters = MachineFilters::forUser($viewer)->connected()->limit(self::MACHINE_LIMIT);
        $machines = $this->machines->findMany($filters);

        return $machines->map(self::offerOf(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountFor(string $ownerId, AccountProvider $provider, Option $chosen = new None()): string
    {
        return $this->accounts->idOnMachine($ownerId, $provider, $chosen);
    }

    /**
     * The machine with the programs it has, and its state when that keeps it from taking a chat.
     */
    private static function offerOf(MachineContract $machine): ChatMachineData
    {
        $status = $machine->status;

        return ChatMachineData::from([
            'name' => $machine->name->get(),
            'drivers' => $machine->drivers,
            'reason' => Option::when($status->isNot(MachineStatus::Online), $status->label(...)),
        ]);
    }
}
