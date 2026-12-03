<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Events\ChatStarted;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * Starting a chat opens the members' inbox through Core and, once that commits, sends the first message when one is
 * given: with none it only opens; a replay returns the saved chat and sends once; a title on members who already have
 * a chat reaches that chat.
 */
#[TestsCommand(StartChatCommand::class)]
final class StartChatTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['messages'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner');
    }

    public function test_a_start_with_no_first_message_opens_and_still_tells_that_the_chat_started(): void
    {
        $this->journal->observeEvents(ChatStarted::class);

        $inboxId = $this->journal->run(new StartChatCommand($this->members()));

        $this->journal->assertEvent(ChatStarted::class, fn (ChatStarted $started) => $started->inboxId === $inboxId);

        $inbox = Inbox::query()->whereKey($inboxId)->exists();
        $this->assertTrue($inbox);
        $message = Message::query()->inInbox($inboxId)->count();
        $this->assertSame(0, $message);
    }

    public function test_an_editor_starts_with_text(): void
    {
        $inboxId = $this->journal->run(new StartChatCommand($this->members(), firstMessage: 'Look at the plan.'));

        $inbox = Inbox::query()->findOrFail($inboxId);
        $this->journal->assertMessageSent($inbox, 'Owner', 'Look at the plan.');
    }

    public function test_a_retried_start_returns_the_saved_chat_and_sends_once(): void
    {
        $key = strtolower((string) Str::ulid());
        $start = new StartChatCommand($this->members(), firstMessage: 'Look at the plan.');

        $first = $this->journal->run($start, $key);
        $again = $this->journal->run($start, $key);

        $this->assertSame($first, $again);
        $inbox = Inbox::query()->findOrFail($first);
        $this->journal->assertMessageSent($inbox, 'Owner', 'Look at the plan.');
    }

    public function test_a_titled_start_of_members_with_a_chat_reaches_that_chat(): void
    {
        $first = $this->journal->run(new StartChatCommand($this->members(), 'Build'));

        $this->assertSame($first, $this->journal->run(new StartChatCommand($this->members(), 'Release')));
        $this->assertSame('Build', Inbox::query()->findOrFail($first)->label);
    }

    /**
     * @return list<ActorReference>
     */
    private function members(): array
    {
        return [
            $this->journal->actorCalled('Owner'),
            $this->journal->actorCalled('Planner'),
        ];
    }
}
