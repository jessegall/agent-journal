<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Enums\Icon;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateChatMarkCommand::class)]
final class CreateChatMarkTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_mark_is_drawn_in_the_chat(): void
    {
        $chat = $this->chat();

        $this->recordEvents();

        $this->actor();

        $mark = $this->dispatch(
            new CreateChatMarkCommand($chat->id, CreateChatMarkData::new(ChatMarkType::Using, ' Bash ')),
        );

        $this->assertSame([ChatMarkType::Using, 'Bash'], [$mark->type, $mark->subject->get()]);
        $this->assertRaised(ChatMarkCreated::class);
    }

    public function test_an_agent_writes_a_working_mark_in_its_chat(): void
    {
        $person = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', [$person, $agent]);
        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Reading the tests');
        $command = new CreateChatMarkCommand($chat->id, $data);

        $mark = $this->asActor($agent, fn () => $this->dispatch($command));

        $this->assertSame(ChatMarkType::Working, $mark->type);
    }

    public function test_an_agent_cannot_write_a_mark_reserved_for_the_journal(): void
    {
        $chat = $this->chat();
        $agent = $this->agentActor();
        $data = CreateChatMarkData::new(ChatMarkType::Using, 'Bash');
        $command = new CreateChatMarkCommand($chat->id, $data);

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch($command)),
            static fn (ChatMarkRefused $refusal): bool => $refusal->refusal === 'chat_mark.system_type',
        );
        $this->assertDatabaseCount('chat_marks', 0);
    }

    public function test_the_journal_can_write_a_tool_request_on_behalf_of_an_agent(): void
    {
        $chat = $this->chat();
        $agent = $this->agentActor();
        $data = CreateChatMarkData::requestOf('Bash', Icon::Activity);
        $command = new CreateChatMarkCommand($chat->id, $data);

        $mark = $this->asActor($agent, fn () => $this->dispatch($command));

        $this->assertSame(ChatMarkType::Using, $mark->type);
        $this->assertDatabaseHas('chat_marks', ['actor_id' => $agent->actorId(), 'inbox_id' => $chat->id]);
    }

    public function test_a_working_mark_in_a_chat_the_writer_is_not_in_is_written_too(): void
    {
        $chat = $this->chat();

        $stranger = $this->newActor();

        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Looking around');

        $command = new CreateChatMarkCommand($chat->id, $data);

        $mark = $this->asActor($stranger, fn () => $this->dispatch($command));

        $this->assertSame(ChatMarkType::Working, $mark->type);
    }

    private function chat(): InboxContract
    {
        $actor = $this->actor();

        return $this->openInbox('Talk', [$actor]);
    }
}
