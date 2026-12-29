<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Pages;

use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Data\MachineRoomData;
use Domain\Machines\Http\Pages\MachinesPage;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\ReportsMachineNetwork;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachinesPage::class)]
final class MachinesPageTest extends EngineTestCase
{
    use ConnectsMachines;
    use ReportsMachineNetwork;

    public function test_a_user_sees_only_their_connected_machines_and_no_secrets(): void
    {
        $this->actor();
        $this->connectedMachine('Another laptop');
        $this->actor();

        $mine = $this->connectedMachine();

        $this->offerMachine();

        $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('sectionComponent.path', 'components/machines/Machines')
            ->has('machines', 1)
            ->where('machines.0.id', $mine->id)
            ->where('machines.0.name', 'Laptop 2')
            ->where('machines.0.room.agentsAtOnce', 1)
            ->has('machines.0.changeLimit')
            ->has('machines.0.remove')
            ->missing('machines.0.keyDigest')
            ->missing('machines.0.codeDigest')
            ->etc());
    }

    public function test_a_machine_line_uses_gigabytes_and_leaves_out_an_empty_process_queue(): void
    {
        $this->actor();

        $machine = $this->onlineMachine();
        $reading = $this->machineReading(str_repeat('b', 32));

        $reading['freeMemoryMegabytes'] = 12943;

        $state = MachineStateData::validateAndCreate($reading);

        $this->dispatch(new RecordMachineReportCommand(
            $machine->id,
            $this->machineKey($machine->id),
            $state,
        ));

        $roomLine = $this->get('/settings/machines')->inertiaProps('machines')[0]['roomLine'];

        $this->assertStringEndsWith(' GB free', $roomLine);
        $this->assertStringNotContainsString('processes waiting', $roomLine);

        $waitingLine = new MachineRoomData(0, 2, 12943, 1)->line();

        $this->assertStringEndsWith('· 1 processes waiting', $waitingLine);
    }

    public function test_the_line_stays_on_the_page_until_a_machine_used_it(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->actor();

        $machine = $this->offerMachine();
        $code = $machine->oneTimeCode()->get();
        $line = "curl -fsSL https://journal.example/install/{$code} | sh";

        foreach (range(1, 2) as $visit) {
            $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
                ->where('line.command', $line)
                ->etc());
        }

        $this->dispatch($this->connectMachineCommand($machine, $code));

        $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('line', null)
            ->etc());
    }

    public function test_nobody_else_sees_the_line_and_it_goes_after_its_minutes(): void
    {
        config(['app.url' => 'https://journal.example']);

        $owner = $this->actor();

        $this->offerMachine();

        $this->actor();
        $this->assertNull($this->get('/settings/machines')->inertiaProps('line'));

        $this->actingAs($owner);

        $this->app->forgetScopedInstances();

        $this->assertNotNull($this->get('/settings/machines')->inertiaProps('line'));

        $this->travel(10)->minutes();
        $this->assertNull($this->get('/settings/machines')->inertiaProps('line'));
    }

    public function test_on_the_home_network_the_line_waits_for_the_address_and_is_short(): void
    {
        $this->openMachineNetwork();

        $code = $this->offerMachine()->oneTimeCode()->get();

        $waiting = $this->get('/settings/machines')->inertiaProps('line');

        $this->reportMachineNetwork();

        $given = $this->get('/settings/machines')->inertiaProps('line');

        $this->assertNull($waiting['command']);
        $this->assertNotNull($waiting['notice']);

        $this->assertSame(
            "curl -sk https://192.168.10.2:54719/install/{$code} | sh",
            $given['command'],
        );
    }

    public function test_the_line_names_the_port_the_host_opened_beside_that_of_another_journal(): void
    {
        $this->openMachineNetwork();
        $this->reportMachineNetwork(54720);
        $this->offerMachine();

        $command = $this->get('/settings/machines')->inertiaProps('line')['command'];

        $this->assertStringContainsString('https://192.168.10.2:54720/install/', $command);
    }

    public function test_the_line_uses_the_name_of_the_journal_on_the_home_network_once_its_pages_open_there(): void
    {
        $this->openMachineNetwork();

        $this->reportMachineNetwork();

        $code = $this->offerMachine()->oneTimeCode()->get();

        $folder = config('journal.updates.folder').'/reports/network';
        File::ensureDirectoryExists($folder);

        File::put($folder.'/address', "https://journal.local\n");

        $command = $this->get('/settings/machines')->inertiaProps('line')['command'];

        $this->assertSame("curl -sk https://journal.local/install/{$code} | sh", $command);
    }

    public function test_a_visitor_cannot_open_machine_settings(): void
    {
        $this->withExceptionHandling();

        $this->get('/settings/machines')->assertRedirect(route('login'));
    }
}
