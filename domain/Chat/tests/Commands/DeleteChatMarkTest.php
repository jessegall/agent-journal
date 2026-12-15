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
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use PhpOption\None;

#[CommandTest(DeleteChatMarkCommand::class)]
final class DeleteChatMarkTest extends EngineTestCase
{
    public function test_the_mark_goes(): void
    {
        $chat = $this->chat();

        $this->actor();

        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, CreateChatMarkData::from(['type' => ChatMarkType::Working]), None::create()));

        $this->recordEvents();

        $this->dispatch(new DeleteChatMarkCommand($mark->id));

        $this->assertDatabaseCount('chat_marks', 0);
        $this->assertRaised(ChatMarkDeleted::class);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}
