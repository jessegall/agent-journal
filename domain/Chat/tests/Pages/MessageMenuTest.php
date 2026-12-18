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
use Carbon\CarbonImmutable;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Core\Inboxes\Commands\UpdateInboxMember\UpdateInboxMemberCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateInboxMemberData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesApi;
use Inertia\Testing\AssertableInertia;

#[Tests(MessageMenu::class)]
final class MessageMenuTest extends EngineTestCase
{
    public function test_a_message_gives_reply_quote_react_then_copy(): void
    {
        $written = CarbonImmutable::parse('2026-12-11 09:12:00');

        $this->travelTo($written);

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $body = implode("\n", ['First line', '    indented', '']);
        $message = $this->domain(InboxesApi::class)->createMessage($chat->id, CreateMessageData::from(['body' => $body]));

        $menu = $this->open($message->id, $actor)->get()->toArray();
        $groups = $menu['groups'];

        $this->assertSame($written->toIso8601String(), $menu['at']);
        $this->assertSame(['reply', 'quote', 'react'], array_column($groups[0]['items'], 'key'));
        $this->assertCount(count(Reaction::cases()), $groups[0]['items'][2]['items']);
        $this->assertSame('chat.react', $groups[0]['items'][2]['items'][0]['action']['type']);
        $this->assertSame(Reaction::cases()[0]->value, $groups[0]['items'][2]['items'][0]['action']['reaction']);
        $this->assertSame('chat.copy', $groups[1]['items'][0]['action']['type']);
    }

    public function test_a_message_in_a_hidden_or_foreign_chat_gives_its_menu_and_one_that_is_gone_none(): void
    {
        $member = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$member]);
        $message = $this->domain(InboxesApi::class)->createMessage($chat->id, CreateMessageData::from(['body' => 'Hello']));

        $this->assertTrue($this->open($message->id, $this->newActor())->isDefined());

        $this->dispatch(new UpdateInboxMemberCommand($chat->id, UpdateInboxMemberData::from(['isHidden' => true])));

        $this->assertTrue($this->open($message->id, $member)->isDefined());
        $this->assertTrue($this->open('01jd8x0g9m3qz6v4k2t7r5w1ca', $member)->isEmpty());
    }

    public function test_the_menu_reply_names_the_message_and_the_conversation_sends_its_controls_once(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $message = $this->domain(InboxesApi::class)->createMessage($chat->id, CreateMessageData::from(['body' => 'Hello']));
        $target = MessageMenu::KEY.'/'.$message->id;

        $this->get("/chats/{$chat->id}?menuTarget={$target}&menuOpening=first")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('conversation.messageControls.0.key', 'reply')
            ->where('conversation.messageControls.1.key', 'quote')
            ->where('conversation.messageControls.2.key', 'copy')
            ->where('conversation.messageControls.2.action.type', 'chat.copy')
            ->where('conversation.messageControls.3.key', 'react')
            ->where('conversation.messageControls.3.items.0.action.type', 'chat.react')
            ->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.status', 'ready')
                ->where('menuReply.subject', $message->id)
                ->where('menuReply.menu.groups.1.key', 'clipboard')));
    }

    /**
     * The menu of the message, as the actor opens it.
     *
     * @param  string  $messageId
     * @param  Actor  $actor
     * @return Option<MenuData>
     */
    private function open(string $messageId, Actor $actor): Option
    {
        $request = MenuRequest::from(['key' => MessageMenu::KEY, 'subject' => $messageId, 'actor' => $actor]);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
