<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(DeleteChatMarkCommand::class)]
final class DeleteChatMarkTest extends EngineTestCase
{
    public function test_the_mark_goes(): void
    {
        $chat = $this->chat();
        $mark = $this->dispatch(new CreateChatMarkCommand($this->actor()->getKey(), $chat->id, new CreateChatMarkData(ChatMarkType::Working)));
        $this->recordEvents();

        $this->dispatch(new DeleteChatMarkCommand($mark->id));

        $this->assertDatabaseCount('chat_marks', 0);
        $this->assertRaised(ChatMarkDeleted::class);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesStore::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
    }
}
