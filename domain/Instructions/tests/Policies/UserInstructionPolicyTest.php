<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Enums\InstructionStatus;
use Domain\Instructions\Mcp\Tools\DeleteUserInstructionTool;
use Domain\Instructions\Mcp\Tools\UpdateUserInstructionTool;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Policies\UserInstructionPolicy;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UserInstructionPolicy::class)]
final class UserInstructionPolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;

    public function test_what_an_agent_proposed_is_changed_by_the_agent_that_wrote_it(): void
    {
        $this->assertRefusesStrangers(UpdateUserInstructionTool::class, fn (): array => [
            'instruction' => $this->newInstructionId($this->current()->actor()),
            'body' => 'Write in short sentences.',
        ]);
    }

    public function test_what_an_agent_proposed_is_deleted_by_the_agent_above_it(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $removal = ['instruction' => $this->newInstructionId($child)];

        $this->useToolOf(DeleteUserInstructionTool::class, $this->agentActor(), $removal)
            ->assertHasErrors([$child->name()]);

        $this->useToolOf(DeleteUserInstructionTool::class, $parent, $removal)->assertHasNoErrors();

        $this->assertSame(0, UserInstruction::query()->count());
    }

    public function test_every_agent_proposes_a_change_of_an_instruction_agents_read(): void
    {
        $instructionId = $this->newInstructionId($this->actor());

        $this->useToolOf(UpdateUserInstructionTool::class, $this->agentActor(), [
            'instruction' => $instructionId,
            'body' => 'Write in short sentences.',
        ])->assertHasNoErrors();

        $statuses = UserInstruction::query()->orderBy('id')->pluck('status')->all();

        $this->assertSame([InstructionStatus::Active, InstructionStatus::Proposed], $statuses);
    }

    /**
     * The id of an instruction the actor wrote.
     */
    private function newInstructionId(Actor $writer): string
    {
        $data = CreateUserInstructionData::new('Tone', 'Write plain words.');

        return $this->asActor($writer, fn (): string => $this->dispatch(new CreateUserInstructionCommand($data))->id);
    }
}
