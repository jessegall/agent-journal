<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Agents\Events\RunningToolChanged;
use App\Deprecated\Http\Enums\PageData;
use Domain\Chat\Events\ChatCommandChanged;
use Domain\Chat\Listeners\BroadcastChatCommand;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;

/**
 * Each change of an agent's activity line changes the running command of the chats the agent is in, named by their
 * inboxes, and of no other chat.
 */
#[TestsMachinery(BroadcastChatCommand::class)]
final class BroadcastChatCommandTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Inboxes open with repeatable read, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_the_chats_of_the_agent_change_their_running_command_and_no_other_chat_does(): void
    {
        $this->journal->owner()->idleAgent('Planner')->idleAgent('Coder')
            ->sharedInbox('Owner', 'Planner')
            ->sharedInbox('Owner', 'Coder');
        $planner = $this->journal->sharedInboxOf('Owner', 'Planner');
        $coder = $this->journal->sharedInboxOf('Owner', 'Coder');
        Event::fake([ChatCommandChanged::class]);

        Event::dispatch(new RunningToolChanged(
            $this->journal->agentCalled('Planner')->id,
            'Bash npm test',
            true,
            '2026-11-28T10:00:00.123456Z',
        ));

        Event::assertDispatched(
            ChatCommandChanged::class,
            fn (ChatCommandChanged $changed) => $changed->eventName() === PageData::ChatCommand->eventNameFor($planner->id),
        );
        Event::assertNotDispatched(
            ChatCommandChanged::class,
            fn (ChatCommandChanged $changed) => $changed->eventName() === PageData::ChatCommand->eventNameFor($coder->id),
        );
    }
}
