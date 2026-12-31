<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Machines\Commands\ApproveMachineRoom\ApproveMachineRoomCommand;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApproveMachineRoomCommand::class)]
final class ApproveMachineRoomTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_the_owner_of_the_machine_says_yes_to_the_room_it_reports(): void
    {
        $this->actor();
        $machine = $this->machineThatAsksForFive();

        $this->post($this->actionFor($machine)->href->get())->assertRedirect();

        $approved = Machine::query()->findOrFail($machine->id);

        $this->assertSame(5, $approved->approved_places->get());
        $this->assertFalse($approved->asksMoreRoom());
    }

    public function test_a_yes_to_room_the_machine_no_longer_reports_changes_nothing(): void
    {
        $this->actor();
        $machine = $this->machineThatAsksForFive();
        $seen = $this->actionFor($machine);

        $this->report($machine->id, 9);
        $this->withExceptionHandling();

        $this->post($seen->href->get())->assertSessionHasErrors('machine');

        $this->assertSame(3, Machine::query()->findOrFail($machine->id)->approved_places->get());
    }

    public function test_another_user_cannot_say_yes_also_an_owner_of_the_journal(): void
    {
        $this->actor();
        $machine = $this->machineThatAsksForFive();
        $action = $this->actionFor($machine);

        $this->actingOwner();
        $this->withExceptionHandling();

        $this->post($action->href->get())->assertSessionHasErrors('machine');

        $this->assertSame(3, Machine::query()->findOrFail($machine->id)->approved_places->get());
    }

    /**
     * A machine that reports five places where its owner approved three.
     */
    private function machineThatAsksForFive(): Machine
    {
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->report($machineId, 5);

        return Machine::query()->findOrFail($machineId);
    }

    /**
     * The button the page shows for what the machine reports now.
     */
    private function actionFor(Machine $machine): PageActionData
    {
        return PageActionData::ofCommand('Allow', ApproveMachineRoomCommand::class, $machine->id, $machine->reportedGrant());
    }

    private function report(string $machineId, int $places): void
    {
        $data = MachineConnectionData::validateAndCreate([
            'door' => 'front', 'caller' => 'unknown', 'version' => '1.0.0', 'protocol' => 1, 'system' => 'linux-arm',
            'docker' => 'on', 'places' => $places, 'memoryBytes' => 4 * 1024 ** 3, 'diskBytes' => 20 * 1024 ** 3,
            'hasYes' => true,
        ]);

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));
    }
}
