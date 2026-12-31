<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Commands;

use App\Http\Data\PageActionData;
use Domain\Machines\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeMachineLimitCommand::class)]
final class ChangeMachineLimitTest extends EngineTestCase
{
    use ConnectsMachines;

    public function test_a_user_can_choose_a_limit_in_place_of_the_memory_based_default(): void
    {
        $this->actor();

        $machine = $this->onlineMachine();
        $action = PageActionData::ofCommand('Agents at once', ChangeMachineLimitCommand::class, $machine->id);

        $this->assertSame(2, $this->agentsAtOnceOf($machine->id));

        $this->post($action->href->get(), ['agentsAtOnce' => 3])->assertRedirect();

        $this->assertSame(3, $this->agentsAtOnceOf($machine->id));
    }

    public function test_another_user_cannot_set_the_limit_of_a_machine_also_as_owner_of_the_journal(): void
    {
        $this->actor();

        $machine = $this->onlineMachine();

        $before = $this->agentsAtOnceOf($machine->id);

        $this->actingOwner();

        $action = PageActionData::ofCommand('Agents at once', ChangeMachineLimitCommand::class, $machine->id);

        $this->withExceptionHandling()->post($action->href->get(), ['agentsAtOnce' => 4])->assertNotFound();

        $this->assertSame($before, $this->agentsAtOnceOf($machine->id));
    }

    /**
     * The agents the machine takes at once, as a read with its room gives it.
     */
    private function agentsAtOnceOf(string $machineId): int
    {
        $filters = MachineFilters::all()->only($machineId)->withRoom();

        return $this->app->make(MachinesApi::class)->findFirst($filters)->get()->room()->agentsAtOnce;
    }
}
