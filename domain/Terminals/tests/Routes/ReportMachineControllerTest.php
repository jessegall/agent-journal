<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Terminals\Http\Controllers\ReportMachineController;
use Domain\Machines\Models\Machine;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportMachineController::class)]
final class ReportMachineControllerTest extends EngineTestCase
{
    use OffersMachines;

    public function test_a_worker_can_report_with_its_own_key_and_no_browser_session(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $key = $this->machineKey($machine->id);
        $reading = $this->machineReading(str_repeat('a', 32));

        $this->signOut();

        $this->withToken($key)->postJson('/machines/next', [
            'machine' => $machine->id,
            'reading' => $reading,
        ])->assertOk()->assertJsonPath('status', 'online');
    }

    public function test_a_wrong_key_cannot_change_a_machine_even_in_its_owners_browser(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $reading = $this->machineReading(str_repeat('a', 32));

        $this->withToken(str_repeat('a', 64))->postJson('/machines/next', [
            'machine' => $machine->id,
            'reading' => $reading,
        ])->assertUnauthorized();

        $stored = Machine::findById($machine->id)->get();

        $this->assertTrue($stored->worker_id->isEmpty());
    }

    public function test_a_removed_machines_key_is_refused(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $key = $this->machineKey($machine->id);
        $reading = $this->machineReading(str_repeat('a', 32));

        $this->dispatch(new RemoveMachineCommand($machine->id));

        $this->signOut();

        $this->withToken($key)->postJson('/machines/next', [
            'machine' => $machine->id,
            'reading' => $reading,
        ])->assertUnauthorized();
    }
}
