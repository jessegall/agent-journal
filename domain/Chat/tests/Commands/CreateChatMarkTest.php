<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use PhpOption\None;

#[CommandTest(CreateChatMarkCommand::class)]
final class CreateChatMarkTest extends EngineTestCase
{
    public function test_a_mark_is_drawn_in_the_chat(): void
    {
        $chat = $this->chat();

        $this->recordEvents();

        $this->actor();

        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, CreateChatMarkData::from([
            'type' => ChatMarkType::Using,
            'subject' => ' Bash ',
        ]), None::create()));

        $this->assertSame([ChatMarkType::Using, 'Bash'], [$mark->type, $mark->subject]);
        $this->assertRaised(ChatMarkCreated::class);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}
