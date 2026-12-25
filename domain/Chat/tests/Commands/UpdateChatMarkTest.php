<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UpdateChatMarkCommand::class)]
final class UpdateChatMarkTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_mark_takes_a_new_detail_and_a_new_value_for_a_detail_it_has(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $data = CreateChatMarkData::new(ChatMarkType::Using, 'mcp__journal__search', details: ['About' => 'setup']);

        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, $data));

        $this->recordEvents();

        $this->dispatch(new UpdateChatMarkCommand($mark->id, UpdateChatMarkData::new('Results', '3')));

        $this->dispatch(new UpdateChatMarkCommand($mark->id, UpdateChatMarkData::new('Results', '4')));

        $details = ChatMark::query()->findOrFail($mark->id)->details->toArray();

        $this->assertSame([
            [
                'label' => 'About',
                'value' => 'setup',
            ],
            [
                'label' => 'Results',
                'value' => '4',
            ],
        ], $details);

        $this->assertRaised(ChatMarkUpdated::class);
    }
}
