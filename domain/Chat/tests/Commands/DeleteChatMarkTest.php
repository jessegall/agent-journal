<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use PhpOption\None;

#[CommandTest(DeleteChatMarkCommand::class)]
final class DeleteChatMarkTest extends EngineTestCase
{
    public function test_the_writer_deletes_its_working_mark(): void
    {
        $chat = $this->chat();
        $mark = $this->mark($chat->id, ChatMarkType::Working);

        $this->recordEvents();

        $this->dispatch(new DeleteChatMarkCommand($mark->id));

        $this->assertDatabaseCount('chat_marks', 0);
        $this->assertRaised(ChatMarkDeleted::class);
    }

    public function test_a_mark_the_journal_wrote_is_not_deleted(): void
    {
        $chat = $this->chat();
        $mark = $this->mark($chat->id, ChatMarkType::Using);

        $this->assertThrows(fn () => $this->dispatch(new DeleteChatMarkCommand($mark->id)), ChatMarkRefused::class);
        $this->assertDatabaseCount('chat_marks', 1);
    }

    public function test_the_working_mark_of_somebody_else_is_not_deleted(): void
    {
        $chat = $this->chat();
        $mark = $this->mark($chat->id, ChatMarkType::Working);
        $command = new DeleteChatMarkCommand($mark->id);

        $this->assertThrows(fn () => $this->asActor($this->newActor(), fn () => $this->dispatch($command)), ChatMarkRefused::class);
        $this->assertDatabaseCount('chat_marks', 1);
    }

    private function mark(string $chatId, ChatMarkType $type): ChatMarkResource
    {
        $data = CreateChatMarkData::from(['type' => $type, 'subject' => 'Reading']);

        return $this->dispatch(new CreateChatMarkCommand($chatId, $data, None::create()));
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}
