<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Pages;

use App\Engine\Settings\Contracts\Settings;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Data\MachineRoomData;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Http\Pages\MachinesPage;
use Domain\Machines\Jobs\FetchProgram;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLineRequest;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Support\MachineNetwork;
use Domain\Machines\Support\ProgramDownload;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\EnrollsMachines;
use Domain\Machines\Tests\Concerns\ReportsMachineNetwork;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachinesPage::class)]
final class MachinesPageTest extends EngineTestCase
{
    use ConnectsMachines;
    use EnrollsMachines;
    use ReportsMachineNetwork;

    public function test_a_user_sees_only_their_machines_of_both_rights_and_no_secrets(): void
    {
        $this->actor();
        $this->connectedMachine('Another laptop');
        $this->actor();

        $mine = $this->connectedMachine();

        $this->openSecureJournal();
        $this->processMachine();
        $this->offerMachine();

        $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('sectionComponent.path', 'components/machines/Machines')
            ->has('machines', 2)
            ->where('machines.0.id', $mine->id)
            ->where('machines.0.name', 'Laptop 2')
            ->has('machines.0.remove')
            ->has('presences', 2)
            ->has('rooms', 2)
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

        $roomLine = $this->get('/settings/machines')->inertiaProps('rooms')[0]['line'];

        $this->assertStringEndsWith(' GB free', $roomLine);
        $this->assertStringNotContainsString('queued', $roomLine);

        $waitingLine = new MachineRoomData(0, 2, 12943, 1)->line();

        $this->assertStringEndsWith('· 1 queued', $waitingLine);
    }

    public function test_the_hosting_line_stays_until_a_machine_used_it(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->actor();

        $machine = $this->offerMachine();
        $code = $machine->oneTimeCode()->get();
        $line = "curl -q -fsS https://journal.example/install/{$code} | sh";

        foreach (range(1, 2) as $visit) {
            $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
                ->where('lines.hostsAgents.command', $line)
                ->etc());
        }

        $this->dispatch($this->connectMachineCommand($machine, $code));

        $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('lines.hostsAgents', null)
            ->etc());
    }

    public function test_the_line_for_runs_shows_until_a_machine_asks_and_then_its_words(): void
    {
        $this->actor();

        $this->openSecureJournal();

        [$line, $offer] = $this->offerProcessLine();

        $this->assertSame($line, $this->get('/settings/machines')->inertiaProps('lines')['runsProcesses']['command']);

        $this->enroll($offer, 'tower');

        $lines = $this->get('/settings/machines')->inertiaProps('lines');

        $this->assertNull($lines['runsProcesses']);
        $this->assertSame('Tower', $lines['request']['name']);
        $this->assertCount(4, $lines['request']['words']);

        $this->post($lines['request']['approve']['href'])->assertSessionHasNoErrors();

        $this->assertSame('Tower', Machine::query()->sole()->name->get());
    }

    public function test_a_press_without_the_program_shows_that_it_is_being_got_and_then_that_it_did_not_come(): void
    {
        config(['app.url' => 'https://journal.example']);

        $owner = $this->actor();
        $this->fakeSecretStorage();
        Queue::fake([FetchProgram::class]);
        $this->dispatch(new OfferProcessLineCommand());

        $getting = $this->get('/settings/machines')->inertiaProps('lines')['program'];

        MachineProgram::refuse(app(ProgramDownload::class)->version(), 'download');
        $this->app->forgetScopedInstances();

        $failed = $this->get('/settings/machines')->inertiaProps('lines')['program'];

        $this->assertNull($getting['retry']);
        $this->assertNotNull($failed['retry']['href']);
        $this->assertNotSame($getting['text'], $failed['text']);

        $this->actingAs($this->actor());
        $this->app->forgetScopedInstances();

        $this->assertNull($this->get('/settings/machines')->inertiaProps('lines')['program']);
        $this->assertSame(1, MachineLineRequest::query()->forActor($owner)->count());
    }

    public function test_nobody_else_sees_the_line_and_it_goes_after_its_minutes(): void
    {
        config(['app.url' => 'https://journal.example']);

        $owner = $this->actor();

        $this->offerMachine();

        $this->actor();
        $this->assertNull($this->get('/settings/machines')->inertiaProps('lines')['hostsAgents']);

        $this->actingAs($owner);

        $this->app->forgetScopedInstances();

        $this->assertNotNull($this->get('/settings/machines')->inertiaProps('lines')['hostsAgents']);

        $this->travel(10)->minutes();
        $this->assertNull($this->get('/settings/machines')->inertiaProps('lines')['hostsAgents']);
    }

    public function test_on_the_home_network_the_line_waits_for_the_address_and_is_short(): void
    {
        $this->openMachineNetwork();

        $code = $this->offerMachine()->oneTimeCode()->get();

        $waiting = $this->get('/settings/machines')->inertiaProps('lines')['hostsAgents'];

        $pin = $this->reportMachineNetwork();

        $given = $this->get('/settings/machines')->inertiaProps('lines')['hostsAgents'];

        $this->assertNull($waiting['command']);
        $this->assertNotNull($waiting['notice']);

        $expected = "curl -q -fsSk --noproxy '*' --pinnedpubkey '{$pin}' https://192.168.10.2:54719/install/{$code} | sh";

        $this->assertSame($expected, $given['command']);
    }

    public function test_the_command_keeps_to_the_port_and_its_pin_once_the_pages_open_on_the_home_network(): void
    {
        $this->openMachineNetwork();

        $pin = $this->reportMachineNetwork();
        $code = $this->offerMachine()->oneTimeCode()->get();
        $folder = config('journal.updates.folder').'/reports/network';

        File::ensureDirectoryExists($folder);

        File::put($folder.'/address', "https://journal.local\n");

        $command = $this->get('/settings/machines')->inertiaProps('lines')['hostsAgents']['command'];
        $expected = "curl -q -fsSk --noproxy '*' --pinnedpubkey '{$pin}' https://192.168.10.2:54719/install/{$code} | sh";

        $this->assertSame($expected, $command);
    }

    public function test_the_local_name_warns_about_the_certificate_and_an_ordinary_address_does_not(): void
    {
        $this->actor();

        $this->assertNull($this->get('/settings/machines')->inertiaProps('browserWarning'));
        $this->assertNotNull($this->get('https://journal.local/settings/machines')->inertiaProps('browserWarning'));
    }

    public function test_a_machine_removed_while_off_is_named_as_not_cleaned_up(): void
    {
        $this->actor();

        $this->openSecureJournal();

        $machine = $this->processMachine();

        $this->dispatch(new RemoveMachineCommand($machine->id));

        $removed = $this->get('/settings/machines')->inertiaProps('removed');

        $this->assertCount(1, $removed);
        $this->assertStringContainsString('Tower', $removed[0]);
    }

    public function test_the_network_setting_says_that_docker_keeps_the_port_closed(): void
    {
        $line = fn (): string => collect($this->get('/settings/machines')->inertiaProps('section')['settings'])
            ->firstWhere('key', 'machines.network')['description'];

        $this->openMachineNetwork();

        $open = $line();

        $this->writeReport('machine-network-closed', "docker\n");

        $this->assertNotSame($open, $line());
        $this->assertSame(__('machines.network_needs_docker'), $line());
    }

    public function test_an_internet_switch_needs_an_https_address(): void
    {
        $this->actingOwner();

        $keys = fn (): array => array_column($this->get('/settings/machines')->inertiaProps('section')['settings'], 'key');

        $this->assertNotContains('machines.internet', $keys());

        config(['app.url' => 'https://journal.example']);

        $this->app->forgetScopedInstances();

        $this->assertContains('machines.internet', $keys());
    }

    public function test_an_owner_finds_every_setting_and_the_switch_of_machines_here_and_nobody_else_does(): void
    {
        $this->actingOwner();

        $page = $this->get('/settings/machines');

        $this->assertContains(MachineLogLine::KEPT, array_column($page->inertiaProps('section')['settings'], 'key'));
        $this->assertTrue($page->inertiaProps('domainSwitch')['isOn']);
        $this->assertSame('pages/settings/partials/DomainSwitch', $page->inertiaProps('sectionFooterComponent')['path']);

        $this->app->forgetScopedInstances();
        $this->actor();

        $this->get('/settings/machines')->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('section.settings', [])
            ->where('domainSwitch', null)
            ->where('sectionFooterComponent', null)
            ->etc());
    }

    #[TestWith([MachineNetwork::SETTING, 'network', 'off'])]
    #[TestWith([ConnectDoors::INTERNET, 'off', 'on'])]
    public function test_an_owner_changes_each_door_on_the_page(string $door, string $chosen, string $default): void
    {
        $this->actingOwner();

        config(['app.url' => 'https://journal.example']);

        $this->app->forgetScopedInstances();

        $settings = $this->app->make(Settings::class);
        $page = fn () => $this->from('/settings/machines');

        $page()->post(route('settings.update', $door), ['value' => $chosen])->assertRedirect('/settings/machines');

        $this->assertSame($chosen, $settings->textOf($door));

        $page()->post(route('settings.reset', $door))->assertRedirect('/settings/machines');

        $this->app->forgetScopedInstances();

        $this->assertSame($default, $this->app->make(Settings::class)->textOf($door));
    }

    public function test_a_visitor_cannot_open_machine_settings(): void
    {
        $this->withExceptionHandling();

        $this->get('/settings/machines')->assertRedirect(route('login'));
    }
}
