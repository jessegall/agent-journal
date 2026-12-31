<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordMachineConnectionCommand::class)]
final class RecordMachineConnectionTest extends EngineTestCase
{
    use ReachesConnectionService;

    public function test_it_is_kept_for_a_machine_that_runs_processes(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $command = new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData());

        $this->assertTrue($this->dispatch($command));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertTrue($machine->isConnectedToService());
    }

    public function test_a_machine_without_the_right_is_not_known(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        $this->dispatch(new StopMachineRightCommand($machineId, MachineRight::RunsProcesses));

        $command = new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData());

        $this->assertFalse($this->dispatch($command));
    }

    public function test_a_report_above_the_yes_counts_as_the_yes_and_asks_a_new_one(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;
        $huge = ['places' => 65535, 'memoryBytes' => 1024 ** 5, 'diskBytes' => 1024 ** 5];

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData($huge)));

        $machine = Machine::query()->findOrFail($machineId);
        $machine->is_attended = false;

        $this->assertSame(3, $machine->grantedPlaces());
        $this->assertSame(4 * 1024 ** 3, $machine->grantedMemoryBytes());
        $this->assertSame(20 * 1024 ** 3, $machine->grantedDiskBytes());
        $this->assertTrue($machine->asksMoreRoom());
    }

    public function test_a_personal_machine_counts_two_places_at_most_and_a_report_only_subtracts(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;
        $three = ['places' => 3, 'memoryBytes' => 1024, 'diskBytes' => 2048];

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData($three)));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertSame(2, $machine->grantedPlaces());
        $this->assertSame(1024, $machine->grantedMemoryBytes());
        $this->assertSame(2048, $machine->grantedDiskBytes());
        $this->assertFalse($machine->asksMoreRoom());
    }

    public function test_a_clock_that_is_off_either_way_gives_the_machine_no_place(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;

        foreach ([180, -180] as $seconds) {
            $data = $this->connectionData(['clock' => now()->getTimestamp() + $seconds]);
            $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));

            $this->assertSame(0, Machine::query()->findOrFail($machineId)->grantedPlaces());
        }

        $data = $this->connectionData(['clock' => now()->getTimestamp() + 60]);
        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));

        $this->assertSame(2, Machine::query()->findOrFail($machineId)->grantedPlaces());
    }

    public function test_a_clock_is_held_against_when_the_service_heard_it_not_when_it_is_stored(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;
        $then = now()->getTimestamp() - 180;
        $data = $this->connectionData(['clock' => $then, 'heardAt' => $then]);

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));

        $this->assertSame(2, Machine::query()->findOrFail($machineId)->grantedPlaces());
    }

    public function test_the_answers_at_the_machine_hold_only_from_protocol_2_on(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;
        $server = ['protocol' => 2, 'places' => 3, 'attended' => false, 'byItself' => true];

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData($server)));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertSame([3, true], [$machine->grantedPlaces(), $machine->allows_by_itself]);

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $this->connectionData(['places' => 3])));

        $machine = Machine::query()->findOrFail($machineId);

        $this->assertSame([2, false], [$machine->grantedPlaces(), $machine->allows_by_itself]);
    }

    public function test_a_hello_that_turns_an_answer_around_writes_one_line(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machineId = $this->processMachine()->id;
        $first = ['protocol' => 2, 'attended' => true, 'byItself' => false];
        $turned = ['protocol' => 2, 'attended' => true, 'byItself' => true];

        foreach ([$first, $turned, $turned] as $values) {
            $data = $this->connectionData($values);
            $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));
        }

        $lines = MachineLogLine::query()->whereIn('type', [
            MachineLogType::SomebodyWorks,
            MachineLogType::NobodyWorks,
            MachineLogType::TakesByItself,
            MachineLogType::TakesNamedOnly,
        ])->get();

        $this->assertSame(
            [[MachineLogType::TakesByItself, 1]],
            $lines->map(static fn (MachineLogLine $line): array => [$line->type, $line->times])->all(),
        );

        $shown = $this->get("/settings/machines/{$machineId}")->inertiaProps('allowed.allowed');

        $this->assertStringEndsWith(__('machines.tests_by_itself'), $shown);
    }

    /**
     * What a machine of protocol 1 sends, with the given values in place of its usual ones.
     *
     * @param  array<string, int|bool>  $values
     */
    private function connectionData(array $values = []): MachineConnectionData
    {
        return MachineConnectionData::validateAndCreate([
            'door' => 'front', 'caller' => 'unknown', 'version' => '1.0.0', 'protocol' => 1, 'system' => 'linux-arm',
            'docker' => 'on', 'places' => 2, 'memoryBytes' => 1, 'diskBytes' => 1, 'hasYes' => true,
            ...$values,
        ]);
    }
}
