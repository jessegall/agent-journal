<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Machines\Commands\ApproveMachine\ApproveMachineCommand;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Exceptions\MachineRefused;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Machines\Tests\Concerns\EnrollsMachines;
use Domain\Machines\Tests\Concerns\ReportsMachineNetwork;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApproveMachineCommand::class)]
final class ApproveMachineTest extends EngineTestCase
{
    use ConnectsMachines;
    use EnrollsMachines;
    use ReportsMachineNetwork;

    public function test_a_new_machine_over_https_with_every_switch_off_is_known_after_the_yes(): void
    {
        $this->actor();
        $this->openSecureJournal();

        $resource = $this->processMachine();
        $machine = Machine::query()->findOrFail($resource->id);

        $this->assertSame('Tower', $machine->name->get());
        $this->assertSame(hash('sha256', 'tower'), $machine->process_key_digest->get());
        $this->assertTrue($machine->process_allowed_at->isDefined());
        $this->assertSame(3, $machine->allowed_places->get());
        $this->assertTrue($machine->key_digest->isEmpty());
    }

    public function test_a_new_machine_over_the_own_network_is_known_after_the_yes(): void
    {
        $this->openMachineNetwork();
        $this->reportMachineNetwork();
        $this->sealProgram();

        $resource = $this->processMachine();

        $this->assertTrue(Machine::query()->findOrFail($resource->id)->process_key_digest->isDefined());
    }

    public function test_a_machine_that_only_runs_processes_is_never_taken_by_the_way_of_hosts_agents(): void
    {
        $this->actor();
        $this->openSecureJournal();

        $machineId = $this->processMachine()->id;
        $state = MachineStateData::validateAndCreate($this->machineReading(str_repeat('a', 32)));

        $this->assertFalse(Machine::query()->connected()->exists());
        $this->assertFalse(Machine::query()->takingWork()->exists());
        $this->assertThrows(
            fn () => $this->dispatch(new RecordMachineReportCommand($machineId, str_repeat('f', 64), $state)),
            MachineRefused::class,
        );
    }

    public function test_a_machine_that_hosts_agents_gets_the_right_and_keeps_all_it_had(): void
    {
        $this->actor();
        $this->openSecureJournal();

        $machineId = $this->onlineMachine()->id;
        $before = Machine::query()->findOrFail($machineId);

        $this->processMachine('tower', 'Tower', new Some($machineId));

        $after = Machine::query()->findOrFail($machineId);

        $this->assertSame(1, Machine::query()->count());
        $this->assertSame('Laptop 2', $after->name->get());
        $this->assertSame($before->key_digest->get(), $after->key_digest->get());
        $this->assertSame($before->seen_until->get(), $after->seen_until->get());
        $this->assertSame($before->worker_id->get(), $after->worker_id->get());
        $this->assertTrue(Machine::query()->takingWork()->exists());
        $this->assertTrue($after->process_key_digest->isDefined());
    }

    public function test_the_yes_takes_only_the_key_of_its_own_line(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $first] = $this->offerProcessLine();
        [, $second] = $this->offerProcessLine();

        $this->enroll($first, 'tower');
        $this->enroll($second, 'rack', 'Rack');

        $this->assertThrows(fn () => $this->approve($first->refresh(), 'rack'), MachineRefused::class);
        $this->assertSame(0, Machine::query()->count());

        $this->approve($first->refresh(), 'tower');
        $this->approve($second->refresh(), 'rack');

        $this->assertSame(['Rack', 'Tower'], Machine::query()->orderBy('name')->get()->map->name->map->get()->all());
    }

    public function test_a_yes_after_the_time_or_without_a_request_makes_no_machine(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->assertThrows(fn () => $this->approve($offer, 'tower'), MachineRefused::class);

        $this->enroll($offer, 'tower');
        $this->travel(5)->minutes();

        $this->assertThrows(fn () => $this->approve($offer->refresh(), 'tower'), MachineRefused::class);
        $this->assertSame(0, Machine::query()->count());
    }

    public function test_a_yes_whose_answer_got_lost_may_be_said_again(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->enroll($offer, 'tower');

        $first = $this->approve($offer->refresh(), 'tower');
        $second = $this->approve($offer->refresh(), 'tower');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Machine::query()->count());
    }

    public function test_the_owner_says_yes_on_a_page(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->enroll($offer, 'tower');

        $address = ReaderActionAddress::of(ApproveMachineCommand::class, $offer->id);

        $this->post($address, ['key' => hash('sha256', 'tower')])->assertSessionHasNoErrors();

        $this->assertSame(1, Machine::query()->count());
    }

    public function test_another_user_cannot_say_yes(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $this->enroll($offer, 'tower');
        $this->actingOwner();
        $this->withExceptionHandling();

        $address = ReaderActionAddress::of(ApproveMachineCommand::class, $offer->id);

        $this->post($address, ['key' => hash('sha256', 'tower')]);

        $this->assertSame(0, Machine::query()->count());
    }

    public function test_the_code_of_a_new_line_is_nothing_to_the_way_of_hosts_agents(): void
    {
        $this->actor();
        $this->openSecureJournal();

        [, $offer] = $this->offerProcessLine();

        $code = $offer->oneTimeCode()->get();

        $this->assertFalse(Machine::query()->withOpenCode($code)->exists());
        $this->signOut();
        $this->postJson('/machines/connect', [
            'code' => $code, 'name' => 'Tower', 'keyDigest' => str_repeat('a', 64), 'accepted' => true,
        ])->assertStatus(410);
        $this->assertSame(0, Machine::query()->count());
    }
}
