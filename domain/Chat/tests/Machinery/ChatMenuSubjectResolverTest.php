<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuGroupData;
use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuItemData;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuReplyData;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Deprecated\Http\Navigation\Support\RecordMenuLoader;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use Domain\Chat\ChatDomain;
use Domain\Chat\Support\Menus\ChatMenuSubjectResolver;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;

/**
 * A chat message's context menu, the Chat pilot: on an ordinary message in a chat the viewer is in it offers Reply and
 * React as the chat's dialogs and Copy, in two groups; a message that is not shown as one is unavailable.
 */
#[TestsMachinery(ChatMenuSubjectResolver::class)]
final class ChatMenuSubjectResolverTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_an_ordinary_message_offers_reply_react_and_copy(): void
    {
        $this->journal->owner()->agent('Planner');
        $chat = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner')
            ->pairChatOf('Owner', 'Planner');
        $messageId = $this->journal->runAs('Owner', new SendMessageCommand($chat->id, 'Run the checks.'))->get()->id;
        $this->journal->actAs('Owner');

        $reply = $this->read((string) $messageId);
        $items = array_merge(...array_map(fn (LayoutMenuGroupData $group) => $group->items, $reply->menu->groups));
        $operations = array_map(fn (LayoutMenuItemData $item) => [$item->key, $item->operation->type], $items);

        $this->assertSame([['chat.reply', 'dialog'], ['chat.react', 'dialog'], ['chat.copy', 'copy']], $operations);
        $this->assertSame(['work', 'copy'], array_map(fn (LayoutMenuGroupData $group) => $group->key, $reply->menu->groups));
    }

    public function test_a_message_not_shown_as_one_is_unavailable(): void
    {
        $this->journal->owner();

        $this->assertThrows(fn () => $this->read('01jzzzzzzzzzzzzzzzzzzzzzzz'), RecordUnavailable::class);
    }

    private function read(string $messageId): RecordMenuReplyData
    {
        $target = RecordMenuTargetData::validateAndCreate([
            'key' => ChatDomain::MESSAGE_MENU,
            'type' => Message::linkType(),
            'id' => $messageId,
        ]);

        return $this->app->make(RecordMenuLoader::class)($target);
    }
}
