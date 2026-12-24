<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateTerminalMessageCommand::class)]
final class CreateTerminalMessageTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SAMPLE_TEXT = 'Please rename the folder.';

    public function test_the_message_is_written_as_its_writer_and_the_readers_have_read_it(): void
    {
        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();
        $data = CreateMessageData::new(self::SAMPLE_TEXT);

        $message = $this->dispatch(new CreateTerminalMessageCommand($chat->owner_id, $chat->inbox_id, $data, [
            $chat->agent_actor_id,
        ]));

        $stored = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chat->inbox_id)->first(20))
            ->values()
            ->all();

        $this->assertCount(1, $stored);
        $this->assertSame($message->id, $stored[0]->id);
        $this->assertSame(self::SAMPLE_TEXT, $stored[0]->body);
        $this->assertSame($chat->owner_id, $stored[0]->actorId);

        $agentActor = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);

        $haystack = $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($chat->inbox_id)->unreadBy($agentActor), new MessageHeaders())
            ->keys()
            ->all();

        $this->assertNotContains(
            $message->id,
            $haystack,
        );
    }
}
