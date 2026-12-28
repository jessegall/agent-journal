<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Terminals\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Terminals\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Terminals\Resources\MachineResource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A connected machine as it appears in Settings.
 */
#[TypeScript]
final class MachineRowData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $status
     * @param  PageActionData  $remove
     * @param  MachineRoomData  $room
     * @param  string  $roomLine  how many agents work there, its free memory and what waits
     * @param  Option<PageActionData>  $changeLimit
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $status,
        public readonly PageActionData $remove,
        public readonly MachineRoomData $room,
        public readonly string $roomLine,
        public readonly Option $changeLimit,
    ) {}

    /**
     * The connection state and the action that revokes the machine's key.
     */
    public static function of(MachineResource $machine, bool $isOwned): self
    {
        $label = __('terminals.machines.remove');
        $confirm = __('terminals.machines.confirm_remove');
        $remove = PageActionData::ofCommand($label, RemoveMachineCommand::class, $machine->id);
        $status = $machine->status->label();
        $changeLimit = new None();

        if ($isOwned) {
            $limitLabel = __('terminals.machines.set_limit');
            $changeLimit = Option::fromValue(PageActionData::ofCommand($limitLabel, ChangeMachineLimitCommand::class, $machine->id));
        }

        return self::from([
            'id' => $machine->id,
            'name' => $machine->name->get(),
            'status' => $status,
            'remove' => $remove->withConfirm($confirm)->asDangerous(),
            'room' => $machine->room,
            'roomLine' => $machine->room->line(),
            'changeLimit' => $changeLimit,
        ]);
    }
}
