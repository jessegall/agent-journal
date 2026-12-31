<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Machines\Commands\ApproveMachineRoom\ApproveMachineRoomCommand;
use Domain\Machines\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Commands\RenameMachine\RenameMachineCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Data\MachineAllowedData;
use Domain\Machines\Data\MachineNameData;
use Domain\Machines\Data\MachineRightData;
use Domain\Machines\Data\MachineRightsData;
use Domain\Machines\Data\MachineRoomLineData;
use Domain\Machines\Data\MachineRowData;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Models\Machine;

/**
 * The parts of a machine as the pages show them.
 */
final readonly class MachineRows
{
    public function __construct(private VisibleMachines $visible) {}

    /**
     * The machine as the list names it; only its owner opens its page.
     */
    public function rowOf(Machine $machine): MachineRowData
    {
        $href = Option::when(
            $this->visible->isOwn($machine),
            static fn (): string => route('settings.machines.show', ['machine' => $machine->id], false),
        );

        return MachineRowData::from([
            'id' => $machine->id,
            'name' => $machine->name->getOrElse(''),
            'href' => $href,
            'remove' => $this->removeOf($machine),
        ]);
    }

    /**
     * The name, with the button that renames a machine whose name now means a place.
     */
    public function nameOf(Machine $machine): MachineNameData
    {
        $name = $machine->name->getOrElse('');
        $isPlace = strtolower($name) === 'here';

        $rename = Option::when($isPlace, static fn (): PageActionData => PageActionData::ofCommand(
            __('machines.rename'),
            RenameMachineCommand::class,
            $machine->id,
        ));

        return MachineNameData::from([
            'name' => $name,
            'rename' => $rename,
        ]);
    }

    /**
     * The two rights, each with what starts it or stops it.
     */
    public function rightsOf(Machine $machine): MachineRightsData
    {
        $hasAgents = $machine->key_digest->isDefined();
        $hasProcesses = $machine->process_key_digest->isDefined();

        $connectAgents = PageActionData::post(
            __('machines.connect'),
            route('machines.offer', ['machineId' => $machine->id], false),
        );

        $connectProcesses = PageActionData::ofCommand(
            __('machines.connect'),
            OfferProcessLineCommand::class,
            $machine->id,
        );

        return MachineRightsData::from([
            'hostsAgents' => $this->rightOf($machine, MachineRight::HostsAgents, $hasAgents, $connectAgents),
            'runsProcesses' => $this->rightOf($machine, MachineRight::RunsProcesses, $hasProcesses, $connectProcesses),
            'remove' => $this->removeOf($machine),
        ]);
    }

    /**
     * The room of the machine, read with the loader before.
     */
    public function roomOf(Machine $machine): MachineRoomLineData
    {
        $room = $machine->loadedRoom()->getOrThrow(RelationNotSelected::named('room'));

        $changeLimit = Option::when(
            $this->visible->isOwn($machine),
            static fn (): PageActionData => PageActionData::ofCommand(
                __('machines.set_limit'),
                ChangeMachineLimitCommand::class,
                $machine->id,
            ),
        );

        return MachineRoomLineData::from([
            'id' => $machine->id,
            'line' => $machine->key_digest->isDefined() ? $room->line() : '',
            'agentsAtOnce' => $room->agentsAtOnce,
            'changeLimit' => $changeLimit,
        ]);
    }

    /**
     * What the machine allows for runs, and what stands around them.
     */
    public function allowedOf(Machine $machine): MachineAllowedData
    {
        if ($machine->process_key_digest->isEmpty()) {
            return MachineAllowedData::from([]);
        }

        $allowed = $machine->allowedLine();
        $isAsking = $this->isAsking($machine);

        return MachineAllowedData::from([
            'allowed' => $allowed->map($machine->withAnswers(...)),
            'walls' => $machine->wallsNotice(),
            'asks' => Option::when($isAsking, $machine->moreRoomLine(...)),
            'allow' => Option::when($isAsking, fn (): PageActionData => $this->allowOf($machine)),
        ]);
    }

    /**
     * Whether the viewer owns the machine and it reports more room than was approved.
     */
    private function isAsking(Machine $machine): bool
    {
        return $this->visible->isOwn($machine) && $machine->asksMoreRoom();
    }

    /**
     * The button that says yes to the room the machine reports now.
     */
    private function allowOf(Machine $machine): PageActionData
    {
        return PageActionData::ofCommand(
            __('machines.more_room_allow'),
            ApproveMachineRoomCommand::class,
            $machine->id,
            $machine->reportedGrant(),
        );
    }

    /**
     * One right: what stops it while on, and what starts it while off, for the owner.
     */
    private function rightOf(
        Machine $machine,
        MachineRight $right,
        bool $isOn,
        PageActionData $connect,
    ): MachineRightData {
        $isOwn = $this->visible->isOwn($machine);
        $connectWhenOff = Option::when($isOwn && ! $isOn, $connect);

        return MachineRightData::from([
            'isOn' => $isOn,
            'connect' => $connectWhenOff,
            'stop' => Option::when($isOwn && $isOn, $this->stopOf($machine, $right, ...)),
        ]);
    }

    /**
     * The button that removes the machine, which says when its program stays behind.
     */
    private function removeOf(Machine $machine): PageActionData
    {
        $confirm = $machine->isLeftBehind()
            ? __('machines.confirm_remove_off')
            : __('machines.confirm_remove');

        return PageActionData::ofCommand(__('machines.remove'), RemoveMachineCommand::class, $machine->id)
            ->withConfirm($confirm)
            ->asDangerous();
    }

    /**
     * The button that stops the right.
     */
    private function stopOf(Machine $machine, MachineRight $right): PageActionData
    {
        return PageActionData::ofCommand(
            __('machines.stop'),
            StopMachineRightCommand::class,
            $machine->id,
            ['right' => $right],
        )->withConfirm(__('machines.confirm_stop'))->asDangerous();
    }
}
