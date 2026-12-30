<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Contracts\SealedProgramSource;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Models\MachineLineRequest;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\OffersProcessLines;
use Domain\Machines\Tests\Concerns\ReportsMachineNetwork;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OfferProcessLineCommand::class)]
final class OfferProcessLineTest extends EngineTestCase
{
    use ConnectsMachines;
    use OffersProcessLines;
    use ReportsMachineNetwork;

    public function test_the_line_names_the_digest_of_its_script_and_ends_with_the_code(): void
    {
        $owner = $this->actor();

        $this->openSecureJournal();

        [$line, $offer] = $this->offerProcessLine();
        $code = $offer->oneTimeCode()->get();
        $address = "https://journal.example/install/m/{$offer->id}";

        $this->assertStringContainsString($address, $line);
        $this->assertStringContainsString(hash('sha256', $offer->script), $line);
        $this->assertStringEndsWith(" {$code}", $line);
        $this->assertStringNotContainsString($code, $offer->script);
        $this->assertStringNotContainsString('--pinnedpubkey', $line);
        $this->assertStringContainsString(MachineKeys::query()->sole()->order_key, $offer->script);
        $this->assertSame($owner->actorId(), $offer->actor_id);
        $this->assertTrue($offer->machine_id->isEmpty());
    }

    public function test_the_keys_are_made_once(): void
    {
        $this->actor();
        $this->openSecureJournal();
        $this->offerProcessLine();

        $first = MachineKeys::query()->sole()->order_key;

        $this->offerProcessLine();

        $this->assertSame($first, MachineKeys::query()->sole()->order_key);
        $this->assertSame(2, MachineOffer::query()->open()->count());
    }

    public function test_on_the_own_network_the_address_is_the_port_and_curl_gets_its_pin(): void
    {
        $this->openMachineNetwork();

        $pin = $this->reportMachineNetwork();

        $this->sealProgram();

        [$line, $offer] = $this->offerProcessLine();

        $this->assertStringContainsString("https://192.168.10.2:54719/install/m/{$offer->id}", $line);
        $this->assertStringContainsString("--pinnedpubkey '{$pin}'", $line);
        $this->assertStringContainsString("'https://Ada.local:54719' 'https://192.168.10.2:54719'", $offer->script);
    }

    public function test_a_press_without_the_program_is_kept_and_asks_for_it(): void
    {
        config(['app.url' => 'https://journal.example']);

        $owner = $this->actor();
        $this->fakeSecretStorage();
        $programs = $this->mock(SealedProgramSource::class);
        $programs->shouldReceive('sealed')->andReturn(new None());
        $programs->shouldReceive('fetch')->twice();

        $first = $this->dispatch(new OfferProcessLineCommand());
        $this->dispatch(new OfferProcessLineCommand());

        $this->assertTrue($first->isEmpty());
        $this->assertSame(0, MachineOffer::query()->count());
        $this->assertSame($owner->actorId(), MachineLineRequest::query()->sole()->actor_id);
    }

    public function test_no_line_while_no_door_leads_to_the_journal(): void
    {
        config(['app.url' => 'http://localhost:54700']);

        $this->actor();
        $this->sealProgram();

        $this->assertThrows(fn () => $this->offerProcessLine(), MachineRefused::class);
    }

    public function test_no_line_while_internet_and_my_network_are_off(): void
    {
        $this->actingOwner();
        $this->openSecureJournal();
        $this->dispatch(new UpdateSettingCommand(ConnectDoors::INTERNET, 'off'));

        $this->assertThrows(fn () => $this->offerProcessLine(), MachineRefused::class);
    }

    public function test_the_network_without_an_address_refuses_the_press(): void
    {
        config(['app.url' => 'http://localhost:54700']);

        $this->openMachineNetwork();
        $this->sealProgram();

        $this->assertThrows(fn () => $this->offerProcessLine(), MachineRefused::class);
    }

    public function test_a_line_for_a_machine_of_another_user_is_refused(): void
    {
        $this->actor();
        $this->openSecureJournal();

        $machineId = $this->connectedMachine()->id;

        $this->actor();

        $this->assertThrows(fn () => $this->offerProcessLine(new Some($machineId)), MachineRefused::class);
        $this->assertSame(0, MachineOffer::query()->count());
    }

    public function test_a_line_for_a_machine_the_user_has_leaves_the_machine_as_it_is(): void
    {
        $this->actor();
        $this->openSecureJournal();

        $machineId = $this->onlineMachine()->id;
        $before = Machine::query()->findOrFail($machineId)->getAttributes();

        [, $offer] = $this->offerProcessLine(new Some($machineId));

        $this->assertSame($machineId, $offer->machine_id->get());
        $this->assertSame($before, Machine::query()->findOrFail($machineId)->getAttributes());
    }
}
