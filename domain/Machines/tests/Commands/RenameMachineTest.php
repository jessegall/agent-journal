<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Machines\Commands\RenameMachine\RenameMachineCommand;
use Domain\Machines\Models\Machine;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(RenameMachineCommand::class)]
final class RenameMachineTest extends EngineTestCase
{
    use ConnectsMachines;

    #[WritesRecords('a machine named here, which no command makes any more')]
    public function test_a_machine_named_here_keeps_its_name_and_id_and_is_renamed(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();

        DB::table('machines')->where('id', $machine->id)->update(['name' => 'here']);

        $address = ReaderActionAddress::of(RenameMachineCommand::class, $machine->id);
        $page = route('settings.machines.show', ['machine' => $machine->id]);
        $name = $this->get($page)->inertiaProps('name');

        $this->assertSame('here', $name['name']);
        $this->assertNotNull($name['rename']);

        $this->post($address, ['name' => 'Atlas'])->assertRedirect();

        $this->assertSame('Atlas', Machine::findById($machine->id)->get()->name->get());
        $this->assertNull($this->get($page)->inertiaProps('name')['rename']);
    }

    public function test_no_machine_is_called_here_or_any(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $address = ReaderActionAddress::of(RenameMachineCommand::class, $machine->id);

        $this->withExceptionHandling();

        $this->post($address, ['name' => 'Here'])->assertSessionHasErrors('name');
        $this->post($address, ['name' => 'any'])->assertSessionHasErrors('name');

        $this->assertSame('Laptop 2', Machine::findById($machine->id)->get()->name->get());
    }

    public function test_another_user_cannot_rename_the_machine_also_as_owner_of_the_journal(): void
    {
        $this->actor();

        $machine = $this->connectedMachine();
        $address = ReaderActionAddress::of(RenameMachineCommand::class, $machine->id);

        $before = Machine::query()->findOrFail($machine->id)->name->get();

        $this->actingOwner();

        $this->withExceptionHandling()->post($address, ['name' => 'Atlas'])->assertNotFound();
        $this->assertSame($before, Machine::query()->findOrFail($machine->id)->name->get());
    }
}
