<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(CreateChatMarkCommand::class)]
final class CreateChatMarkTest extends EngineTestCase
{
    public function test_a_mark_is_drawn_in_the_chat(): void
    {
        $chat = $this->chat();
        $this->recordEvents();

        $mark = $this->dispatch(new CreateChatMarkCommand($this->actor()->getKey(), new CreateChatMarkData($chat->id, ChatMarkType::Using, ' Bash ')));

        $this->assertSame([ChatMarkType::Using, 'Bash'], [$mark->type, $mark->subject]);
        $this->assertRaised(ChatMarkCreated::class);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesDomain::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
    }
}
