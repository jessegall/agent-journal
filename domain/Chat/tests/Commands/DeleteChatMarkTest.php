<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(DeleteChatMarkCommand::class)]
final class DeleteChatMarkTest extends EngineTestCase
{
    public function test_the_mark_goes(): void
    {
        $chat = $this->chat();
        $mark = $this->domain(ChatDomain::class)->createMark($this->actor(), new CreateChatMarkData($chat->id, ChatMarkType::Working));
        $this->recordEvents();

        $this->dispatch(new DeleteChatMarkCommand($this->actor()->getKey(), $mark->id));

        $this->assertDatabaseCount('chat_marks', 0);
        $this->assertRaised(ChatMarkDeleted::class);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesDomain::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
    }
}
