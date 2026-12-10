<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Messages\Commands\ReadUnreadMessages\ReadUnreadMessagesCommand;
use App\Messages\Events\MessageRead;
use App\Messages\Models\MessageReadEntry;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * A member reads every message it has not read yet, oldest first, and a second read finds none; a read past the page
 * limit records and raises MessageRead only for the messages it returns.
 */
#[TestsCommand(ReadUnreadMessagesCommand::class)]
final class ReadUnreadMessagesTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['messages', 'message_reads'];

    public function test_the_unread_messages_are_read_once(): void
    {
        $firstBody = 'Start the build.';
        $secondBody = 'Then the tests.';
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $this->journal->postMessage('Owner', $chat, $firstBody);
        $this->journal->postMessage('Owner', $chat, $secondBody);

        $first = $this->journal->actAs('Planner')->run(new ReadUnreadMessagesCommand())->get();
        $second = $this->journal->run(new ReadUnreadMessagesCommand())->get();

        $actual = array_map(fn ($shown) => $shown->body, $first->messages);
        $this->assertSame(
            [$firstBody, $secondBody],
            $actual,
        );
        $this->assertSame([], $second->messages);
    }

    #[TimeLimit(seconds: 6, reason: 'It posts one message past the bulk limit, and each one reaches the reader\'s open stack.')]
    public function test_a_bulk_read_past_the_limit_raises_facts_only_for_the_messages_it_returns(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');

        foreach (range(1, ReadUnreadMessagesCommand::LIMIT + 1) as $number) {
            $this->journal->postMessage('Owner', $chat, "Step {$number}.");
        }

        Event::fake([MessageRead::class]);

        $shown = $this->journal->actAs('Planner')->run(new ReadUnreadMessagesCommand())->get();

        Event::assertDispatchedTimes(MessageRead::class, ReadUnreadMessagesCommand::LIMIT);
        $this->assertSame(
            [ReadUnreadMessagesCommand::LIMIT, ReadUnreadMessagesCommand::LIMIT],
            [count($shown->messages), MessageReadEntry::query()->count()],
        );
    }
}
