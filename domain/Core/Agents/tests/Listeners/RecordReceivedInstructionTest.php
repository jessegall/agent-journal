<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use Domain\Core\Agents\Listeners\RecordReceivedInstruction;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RecordReceivedInstruction::class)]
final class RecordReceivedInstructionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_only_what_the_parent_wrote_and_the_subagent_read_becomes_its_instruction(): void
    {
        Queue::fake();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $inboxes = $this->domain(InboxesApi::class);
        $question = $this->asActor($child, fn (): string => $this->write($inboxId, 'The web ones only?'));
        $work = AgentAssignment::query()->forInbox($inboxId)->sole();

        $this->asActor($parent, static fn () => $inboxes->read($inboxId, [$question => 1]));

        $this->assertTrue($work->refresh()->received_message_id->isEmpty());

        $answer = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Only the web ones.'));

        $this->assertTrue($work->refresh()->received_message_id->isEmpty());

        $this->asActor($child, static fn () => $inboxes->read($inboxId, [$answer => 1]));

        $this->assertSame($answer, $work->refresh()->received_message_id->get());
    }
}
