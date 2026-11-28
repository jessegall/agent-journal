<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Models\Inboxes\Inbox;
use App\Models\Messages\Message;
use App\Support\ActorReference;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Throwable;

/**
 * Starting a chat opens the members' inbox through Core and sends the first message when one is given: with none it
 * only opens; a refused first message leaves no new chat; a replay returns the saved chat and sends once; a title on
 * members who already have a chat reaches that chat.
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

    public function test_a_start_with_no_first_message_only_opens(): void
    {
        $inboxId = $this->journal->run(new StartChatCommand($this->members()));

        $this->assertTrue(Inbox::query()->whereKey($inboxId)->exists());
        $this->assertSame(0, Message::query()->inInbox($inboxId)->count());
    }

    public function test_an_editor_starts_with_text(): void
    {
        $inboxId = $this->journal->run(new StartChatCommand($this->members(), firstMessage: 'Look at the plan.'));

        $this->journal->assertMessageSent(Inbox::query()->findOrFail($inboxId), 'Owner', 'Look at the plan.');
    }

    public function test_a_refused_first_message_leaves_no_new_chat(): void
    {
        $chats = Inbox::query()->unnamed()->count();

        $this->assertThrows(
            fn () => $this->journal->run(new StartChatCommand($this->members(), firstMessage: '')),
            Throwable::class,
        );

        $this->assertSame($chats, Inbox::query()->unnamed()->count());
    }

    public function test_a_retried_start_returns_the_saved_chat_and_sends_once(): void
    {
        $key = strtolower((string) Str::ulid());
        $start = new StartChatCommand($this->members(), firstMessage: 'Look at the plan.');

        $first = $this->journal->run($start, $key);
        $again = $this->journal->run($start, $key);

        $this->assertSame($first, $again);
        $this->journal->assertMessageSent(Inbox::query()->findOrFail($first), 'Owner', 'Look at the plan.');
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
