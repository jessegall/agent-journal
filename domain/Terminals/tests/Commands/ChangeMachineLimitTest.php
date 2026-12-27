<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Http\Data\PageActionData;
use Domain\Terminals\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeMachineLimitCommand::class)]
final class ChangeMachineLimitTest extends EngineTestCase
{
    use OffersMachines;

    public function test_a_user_can_choose_a_limit_in_place_of_the_memory_based_default(): void
    {
        $this->actor();
        $machine = $this->onlineMachine();
        $stored = Machine::findById($machine->id)->get();
        $action = PageActionData::ofCommand('Agents at once', ChangeMachineLimitCommand::class, $machine->id);

        $this->assertSame(2, $stored->room()->agentsAtOnce);

        $this->post($action->href->get(), ['agentsAtOnce' => 3])->assertRedirect();

        $this->assertSame(3, $stored->refresh()->room()->agentsAtOnce);
    }

    public function test_a_journal_owner_cannot_set_another_users_machine_limit(): void
    {
        $this->actor();
        $machine = $this->onlineMachine();
        $this->actingOwner();
        $action = PageActionData::ofCommand('Agents at once', ChangeMachineLimitCommand::class, $machine->id);
        $this->withExceptionHandling();

        $this->post($action->href->get(), ['agentsAtOnce' => 4])->assertNotFound();

        $this->assertSame(2, Machine::findById($machine->id)->get()->room()->agentsAtOnce);
    }
}
