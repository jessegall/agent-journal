<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\ReceiveInstruction\ReceiveInstructionCommand;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ReceiveInstructionCommand::class)]
final class ReceiveInstructionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_newest_message_stays_the_instruction_and_a_deleted_one_never_becomes_it(): void
    {
        Queue::fake();

        [$parent, , $inboxId, $briefId] = $this->assignedFamily();
        $newestId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Read the tests too.'));
        $deletedId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Never mind.'));
        $work = AgentAssignment::query()->forInbox($inboxId)->sole();

        $this->asActor($parent, fn () => $this->dispatch(new DeleteMessageCommand($inboxId, $deletedId)));

        foreach ([$newestId, $briefId, $deletedId] as $messageId) {
            $this->dispatch(new ReceiveInstructionCommand($work->id, $messageId));

            $this->assertSame($newestId, $work->refresh()->received_message_id->get());
        }
    }
}
