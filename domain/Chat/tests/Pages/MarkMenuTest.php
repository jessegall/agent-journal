<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Http\Menus\MarkMenu;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;
use PhpOption\Option;

#[Tests(MarkMenu::class)]
final class MarkMenuTest extends EngineTestCase
{
    public function test_a_mark_copies_the_line_it_shows(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, CreateChatMarkData::from(['type' => ChatMarkType::Working]), None::create()));

        $copy = $this->open($mark->id, $actor)->get()->toArray()['groups'][0]['items'][0];

        $this->assertSame('copy-text', $copy['action']['type']);
        $this->assertSame(ChatMark::query()->findOrFail($mark->id)->text(), $copy['action']['text']);
    }

    public function test_a_mark_in_a_hidden_or_foreign_chat_is_unavailable(): void
    {
        $member = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$member]);
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, CreateChatMarkData::from(['type' => ChatMarkType::Working]), None::create()));

        $this->assertTrue($this->open($mark->id, $this->newActor())->isEmpty());

        $this->dispatch(new UpdateInboxMemberCommand($chat->id, UpdateInboxMemberData::from(['isHidden' => true])));

        $this->assertTrue($this->open($mark->id, $member)->isEmpty());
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
