<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Commands;

use App\Engine\Domains\Exceptions\ShippedRefused;
use App\Engine\Instructions\Contracts\InstructionComposer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Instructions\Commands\UpdateShippedInstruction\UpdateShippedInstructionCommand;
use Domain\Instructions\Data\UpdateShippedInstructionData;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Tests\Support\ShipsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateShippedInstructionCommand::class)]
final class UpdateShippedInstructionTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShipsInstructions;

    public function test_agents_read_the_users_text_of_a_changed_piece(): void
    {
        $user = $this->actingOwner();

        $instruction = $this->access();

        $this->rewrite($instruction, "# Access\n\nAsk first.");

        $this->assertSame(['text'], ShippedInstruction::query()->findOrFail($instruction->id)->changedParts());
        $this->assertStringContainsString('Ask first.', $this->app->make(InstructionComposer::class)->textFor($user));
    }

    public function test_an_agent_changes_no_shipped_piece(): void
    {
        $this->actingOwner();

        $instruction = $this->access();
        $agent = $this->agentActor();

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->rewrite($instruction, 'Mine.')),
            ShippedRefused::class,
        );
    }
}
