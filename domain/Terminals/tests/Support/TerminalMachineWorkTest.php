<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Actions\ReaderActionAddress;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Support\TerminalChatMachines;
use Domain\Terminals\Support\TerminalMachineWork;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalMachineWork::class)]
final class TerminalMachineWorkTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use OffersMachines;
    use StartsTerminalChats;

    public function test_removing_the_machine_revokes_its_run_token_and_leaves_the_parents_run_active(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $command = $this->startOnMachine($machine, $parent);

        $this->asActor($parent->actorId, fn () => $this->dispatch($command));

        $token = MachineAgent::query()->sole()->start['token'];

        $this->assertTrue(DriverRun::query()->withToken($token)->exists());

        $this->post(ReaderActionAddress::of(RemoveMachineCommand::class, $machine->id))->assertRedirect();

        $this->assertFalse(DriverRun::query()->withToken($token)->exists());
        $this->assertTrue(DriverRun::query()->findOrFail($parent->id)->isActive());
    }

    public function test_the_page_of_machines_asks_the_places_as_often_for_one_machine_as_for_ten(): void
    {
        $this->actor();
        $this->onlineMachine('Laptop 1');

        $visit = fn () => $this->get('/settings/machines')->inertiaProps('machines');
        $one = count($this->queriesOn('machine_agents', $visit));
        $waitingForOne = count($this->queriesOn('processes', $visit));

        foreach (range(2, 10) as $number) {
            $this->onlineMachine("Laptop {$number}");
        }

        $this->assertSame(1, $one);
        $this->assertCount($one, $this->queriesOn('machine_agents', $visit));
        $this->assertCount($waitingForOne, $this->queriesOn('processes', $visit));
    }

    public function test_the_menu_of_machines_and_a_read_by_id_ask_for_no_places(): void
    {
        $this->actor();
        $machine = $this->onlineMachine();

        $asked = $this->queriesOn('machine_agents', function () use ($machine): void {
            $this->app->make(TerminalChatMachines::class)->offers();
            $this->app->make(MachinesApi::class)->findById($machine->id);
        });

        $this->assertSame([], $asked);

        $this->expectException(RelationNotSelected::class);

        $this->app->make(MachinesApi::class)->findOrFailById($machine->id)->room();
    }
}
