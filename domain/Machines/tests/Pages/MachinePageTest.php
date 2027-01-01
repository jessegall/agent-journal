<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Pages;

use App\Engine\Health\Commands\RecordAgentActivity\RecordAgentActivityCommand;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Options\Some;
use Domain\Machines\Commands\HearConnectionService\HearConnectionServiceCommand;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\RecordMachineGone\RecordMachineGoneCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Http\Pages\MachinePage;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\EnrollsMachines;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MachinePage::class)]
final class MachinePageTest extends EngineTestCase
{
    use ConnectsMachines;
    use EnrollsMachines;
    use ReachesConnectionService;

    public function test_the_page_shows_both_rights_each_with_its_own_button(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();

        $this->get("/settings/machines/{$machine->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('sectionComponent.path', 'components/machines/Machine')
            ->where('name.name', 'Laptop 2')
            ->where('rights.hostsAgents.isOn', true)
            ->has('rights.hostsAgents.stop')
            ->where('rights.runsProcesses.isOn', false)
            ->has('rights.runsProcesses.connect')
            ->where('presence.runsProcesses', null)
            ->etc());
    }

    public function test_the_page_stays_after_its_last_right_is_stopped_and_offers_both_again(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $address = "/settings/machines/{$machine->id}";
        $stop = $this->get($address)->inertiaProps('rights.hostsAgents.stop');

        $this->from($address)->post($stop['href'])->assertRedirect($address);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('rights.hostsAgents.isOn', false)
            ->has('rights.hostsAgents.connect')
            ->has('rights.runsProcesses.connect')
            ->etc());
    }

    public function test_a_personal_machine_that_allows_three_shows_two_of_three(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->reachConnectionService();

        $machine = $this->processMachine();

        $line = $this->get("/settings/machines/{$machine->id}")->inertiaProps('allowed.allowed');

        $this->assertStringContainsString(__('machines.personal_places', [
            'places' => 2,
            'approved' => 3,
        ]), $line);
    }

    public function test_a_connected_machine_is_online_at_once_and_gone_after_a_report(): void
    {
        $this->actor();

        $this->openSecureJournal();

        $machine = $this->processMachine();

        $this->connect($machine->id);

        $presence = $this->get("/settings/machines/{$machine->id}")->inertiaProps('presence')['runsProcesses'];

        $this->assertSame(__('machines.online'), $presence['label']);
        $this->assertSame('192.168.1.5', $presence['from']);
        $this->assertNotNull($presence['since']);

        $this->dispatch(new RecordMachineGoneCommand(now()->getTimestamp(), new Some($machine->id)));

        $presence = $this->get("/settings/machines/{$machine->id}")->inertiaProps('presence')['runsProcesses'];

        $this->assertSame(__('machines.offline'), $presence['label']);
    }

    public function test_a_silent_service_turns_online_into_last_seen(): void
    {
        $this->actor();

        $this->openSecureJournal();

        $machine = $this->processMachine();

        $this->connect($machine->id);

        $this->travel(4)->minutes();

        $presence = $this->get("/settings/machines/{$machine->id}")->inertiaProps('presence')['runsProcesses'];

        $this->assertSame(__('machines.last_seen'), $presence['label']);
    }

    public function test_the_page_lists_the_agents_that_started_commands_on_this_machine_alone(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $user = $this->actor()->actorId();
        $machine = $this->connectedMachine();
        $counter = $this->app->make(CommandStartCounter::class);
        $at = (float) now()->getTimestamp();

        $counter->keepActorPlace($user, new CommandPlace(new Some($machine->id)));
        $counter->keepCommandPlace('elsewhere', new CommandPlace(isOnJournal: true));

        $counter->count([
            new CountedStart('here', $user, $at, 'once'),
            new CountedStart('elsewhere', $user, $at, 'once'),
        ]);

        $this->travelTo('2026-12-31 12:01:01');

        $this->dispatch(new RecordAgentActivityCommand());

        $this->get("/settings/machines/{$machine->id}")->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('agentActivity.items', 1)
            ->where('agentActivity.items.0.key', $user)
            ->where('agentActivity.items.0.starts', 1)
            ->etc());
    }

    public function test_the_machine_of_another_user_is_not_found(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();

        $this->actor();
        $this->withExceptionHandling();

        $this->get("/settings/machines/{$machine->id}")->assertNotFound();
    }

    private function connect(string $machineId): void
    {
        $this->dispatch(new HearConnectionServiceCommand());

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), MachineConnectionData::validateAndCreate([
            'door' => 'network',
            'caller' => '192.168.1.5',
            'version' => '1.0.0',
            'protocol' => 1,
            'system' => 'mac-arm',
            'docker' => 'on',
            'places' => 3,
            'memoryBytes' => 4 * 1024 ** 3,
            'diskBytes' => 20 * 1024 ** 3,
            'updateRefused' => null,
            'hasYes' => true,
        ])));
    }
}
