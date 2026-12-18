<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Mcp\ToolLabelReader;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Menus\MarkMenu;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\InboxesApi;

#[Tests(MarkMenu::class)]
final class MarkMenuTest extends EngineTestCase
{
    /**
     * The secret.
     */
    private const string SECRET = 'sk-secret-7731-never-shown';

    public function test_a_mark_copies_the_line_it_shows(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $data = CreateChatMarkData::from(['type' => ChatMarkType::Working, 'subject' => 'Reading']);
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, $data));

        $copy = $this->open($mark->id, $actor)->get()->toArray()['groups'][0]['items'][0];

        $this->assertSame('copy-text', $copy['action']['type']);
        $chatMark = ChatMark::query()->findOrFail($mark->id);
        $this->assertSame($chatMark->text(), $copy['action']['text']);
    }

    public function test_an_old_mark_of_a_known_tool_reads_and_copies_as_the_tool_s_words(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $mark = $this->markOf($chat->id, ChatMarkType::Using, 'Read');

        $words = $this->app->make(ToolLabelReader::class)->labelOf('Read');

        $this->assertSame($words, $this->copiedText($mark->id, $actor));
        $this->assertSame($words, $this->entryText($chat->id, $mark->id));
    }

    public function test_an_old_mark_of_an_unknown_tool_does_not_name_it(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $mark = $this->markOf($chat->id, ChatMarkType::Using, self::SECRET);

        $this->assertSame(__('chat.mark_summary.unknown_tool'), $this->copiedText($mark->id, $actor));
        $this->assertSame(__('chat.mark_summary.unknown_tool'), $this->entryText($chat->id, $mark->id));
    }

    public function test_a_long_line_is_cut_to_its_limit_without_control_characters_and_copies_the_same(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $mark = $this->markOf($chat->id, ChatMarkType::Activity, "Saved\u{7}".str_repeat('a', 180));

        $shown = $this->entryText($chat->id, $mark->id);

        $this->assertSame(120, mb_strlen($shown));
        $this->assertStringNotContainsString("\u{7}", $shown);
        $this->assertSame($shown, $this->copiedText($mark->id, $actor));
    }

    public function test_a_mark_in_a_hidden_or_foreign_chat_gives_its_menu(): void
    {
        $member = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$member]);
        $data = CreateChatMarkData::from(['type' => ChatMarkType::Working, 'subject' => 'Reading']);
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, $data));

        $this->assertTrue($this->open($mark->id, $this->newActor())->isDefined());

        $this->dispatch(new UpdateInboxMemberCommand($chat->id, UpdateInboxMemberData::from(['isHidden' => true])));

        $this->assertTrue($this->open($mark->id, $member)->isDefined());
    }

    /**
     * A mark of the type and subject in the chat, as the journal wrote it.
     */
    private function markOf(string $chatId, ChatMarkType $type, string $subject): ChatMarkResource
    {
        $data = CreateChatMarkData::from(['type' => $type, 'subject' => $subject]);

        return $this->dispatch(new CreateChatMarkCommand($chatId, $data));
    }

    /**
     * The text the mark's Copy puts on the clipboard, as the actor opens its menu.
     */
    private function copiedText(string $markId, Actor $actor): string
    {
        return $this->open($markId, $actor)->get()->toArray()['groups'][0]['items'][0]['action']['text'];
    }

    /**
     * The text the mark's line shows in the chat.
     */
    private function entryText(string $chatId, string $markId): string
    {
        $entries = $this->get("/chats/{$chatId}")->viewData('page')['props']['entries']['items'] ?? [];
        $entry = array_find($entries, static fn (array $item): bool => ($item['id'] ?? '') === $markId);

        return (string) ($entry['text'] ?? '');
    }

    /**
     * The menu of the mark, as the actor opens it.
     *
     * @param  string  $markId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $markId, Actor $actor): Option
    {
        $request = MenuRequest::from(['key' => MarkMenu::KEY, 'subject' => $markId, 'actor' => $actor]);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
