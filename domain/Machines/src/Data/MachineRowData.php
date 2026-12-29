<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Machines\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Commands\RenameMachine\RenameMachineCommand;
use Domain\Machines\Resources\MachineResource;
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
     * @param  Option<PageActionData>  $rename  only for a machine whose name now means a place
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $status,
        public readonly PageActionData $remove,
        public readonly MachineRoomData $room,
        public readonly string $roomLine,
        public readonly Option $changeLimit,
        public readonly Option $rename,
    ) {}

    /**
     * The connection state and the action that revokes the machine's key.
     */
    public static function of(MachineResource $machine, bool $isOwned): self
    {
        $label = __('machines.remove');
        $confirm = __('machines.confirm_remove');
        $remove = PageActionData::ofCommand($label, RemoveMachineCommand::class, $machine->id);
        $status = $machine->status->label();
        $changeLimit = new None();
        $rename = new None();

        if ($isOwned && strtolower($machine->name->get()) === 'here') {
            $renameLabel = __('machines.rename');
            $rename = Option::fromValue(PageActionData::ofCommand($renameLabel, RenameMachineCommand::class, $machine->id));
        }

        if ($isOwned) {
            $limitLabel = __('machines.set_limit');
            $changeLimit = Option::fromValue(PageActionData::ofCommand($limitLabel, ChangeMachineLimitCommand::class, $machine->id));
        }

        return self::from([
            'id' => $machine->id,
            'name' => $machine->name->get(),
            'status' => $status,
            'remove' => $remove->withConfirm($confirm)->asDangerous(),
            'room' => $machine->room(),
            'roomLine' => $machine->room()->line(),
            'changeLimit' => $changeLimit,
            'rename' => $rename,
        ]);
    }
}
