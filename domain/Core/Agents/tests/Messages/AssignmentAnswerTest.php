<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Enums\AwaitOutcome;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\AssignmentAnswer;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignmentAnswer::class)]
final class AssignmentAnswerTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    public function test_a_report_answers_the_last_words_of_the_parent_the_child_received_and_starts_it(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $received = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Read the tests too.'));
        $this->receive($child, $inboxId, [$received => 1]);

        $this->fillInbox($inboxId, $child, 26);

        $edited = UpdateMessageData::new('Read the tests of the API too.');
        $this->asActor($parent, fn () => $this->dispatch(new UpdateMessageCommand($inboxId, $received, $edited)));
        $this->asActor($parent, fn (): string => $this->write($inboxId, 'And the docs.'));

        Queue::fakeExcept([DeliverMessage::class]);

        $this->report($child, $inboxId);

        $this->assertDatabaseHas('messages', ['body' => 'Both are fine.', 'replies_to_message_id' => $received]);
        $this->assertDatabaseHas('agent_assignments', [
            'received_message_id' => $received,
            'received_message_version' => 1,
        ]);
        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $job): bool => $job->actorId === $parent->actorId,
        );
    }

    public function test_what_a_child_writes_while_it_waits_for_a_command_answers_nothing_and_starts_nobody(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $processId = $this->backgroundProcessOf($child, $inboxId, 'tests', 'npm test');
        $await = new AwaitProcessCommand($processId, new Some($inboxId));
        $this->asActor($child, fn (): AwaitOutcome => $this->dispatch($await));

        Queue::fakeExcept([DeliverMessage::class]);

        $this->report($child, $inboxId);

        $this->assertDatabaseHas('messages', ['body' => 'Both are fine.', 'replies_to_message_id' => null]);
        Queue::assertNotPushed(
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

    /**
     * The actor reads the messages, each in the version it was given.
     *
     * @param  AgentResource  $reader
     * @param  string  $inboxId
     * @param  array<string, int>  $versions
     */
    private function receive(AgentResource $reader, string $inboxId, array $versions): void
    {
        $this->asActor($reader, fn () => $this->domain(InboxesApi::class)->read($inboxId, $versions));
    }

    /**
     * @return void
     */
    private function report(AgentResource $writer, string $inboxId): void
    {
        $this->asActor($writer, static fn (): mixed => JournalServer::tool(CreateMessageTool::class, [
            'to' => $inboxId,
            'body' => 'Both are fine.',
        ])->assertHasNoErrors());
    }

    /**
     * Puts messages of the actor in the inbox, as many as asked, without sending each of them.
     */
    #[WritesRecords('more messages than one page, which only have to stand there and take long to send one by one')]
    private function fillInbox(string $inboxId, Actor $actor, int $count): void
    {
        $last = (int) DB::table('messages')->where('inbox_id', $inboxId)->max('number');

        DB::table('messages')->insert(array_map(static fn (int $step): array => [
            'id' => strtolower((string) Str::ulid()),
            'inbox_id' => $inboxId,
            'actor_id' => $actor->actorId(),
            'number' => $last + $step,
            'body' => "Read file {$step}.",
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count)));
    }
}
