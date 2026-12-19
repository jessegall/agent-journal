<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Actors\ActorResolver;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Terminals\Commands\CreateTerminalMessage\CreateTerminalMessageCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[CommandTest(CreateTerminalMessageCommand::class)]
final class CreateTerminalMessageTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SAMPLE_TEXT = 'Please rename the folder.';

    public function test_the_message_is_written_as_its_writer_and_the_readers_have_read_it(): void
    {
        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();
        $data = CreateMessageData::from(['body' => self::SAMPLE_TEXT]);

        $message = $this->dispatch(new CreateTerminalMessageCommand($chat->owner_id, $chat->inbox_id, $data, [
            $chat->agent_actor_id,
        ]));

        $stored = $this->domain(InboxesApi::class)->messagesAfter($chat->inbox_id, 20)->all();

        $this->assertCount(1, $stored);
        $this->assertSame($message->id, $stored[0]->id);
        $this->assertSame(self::SAMPLE_TEXT, $stored[0]->body);
        $this->assertSame($chat->owner_id, $stored[0]->actorId);

        $agentActor = $this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id);

        $this->assertNotContains($message->id, $this->domain(InboxesApi::class)->unreadMessageIdsOf($chat->inbox_id, $agentActor));
    }
}
