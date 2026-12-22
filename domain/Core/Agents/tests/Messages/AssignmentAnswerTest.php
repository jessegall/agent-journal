<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\AssignmentAnswer;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AssignmentAnswer::class)]
final class AssignmentAnswerTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_report_a_subagent_sends_itself_answers_the_newest_words_of_its_parent_and_starts_it(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $newest = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Read the tests too.'));
        Queue::fake();

        $this->report($child, $inboxId);

        $this->assertDatabaseHas('messages', ['body' => 'Both are fine.', 'replies_to_message_id' => $newest]);
        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->actorId === $parent->actorId,
        );
    }

    public function test_what_the_parent_writes_there_answers_nothing(): void
    {
        [$parent, , $inboxId] = $this->assignedFamily();

        $this->report($parent, $inboxId);

        $this->assertDatabaseHas('messages', ['body' => 'Both are fine.', 'replies_to_message_id' => null]);
    }

    private function report(AgentResource $writer, string $inboxId): void
    {
        $this->asActor($writer, static fn (): mixed => JournalServer::tool(CreateMessageTool::class, [
            'to' => $inboxId,
            'body' => 'Both are fine.',
        ])->assertHasNoErrors());
    }
}
