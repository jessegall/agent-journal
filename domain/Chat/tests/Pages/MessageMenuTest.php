<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Carbon\CarbonImmutable;
use Domain\Chat\Http\Menus\AutomationMessageMenuExtension;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Enums\Reaction;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(MessageMenu::class)]
#[CoversClass(AutomationMessageMenuExtension::class)]
final class MessageMenuTest extends EngineTestCase
{
    public function test_a_message_gives_reply_quote_react_then_copy(): void
    {
        $written = CarbonImmutable::parse('2026-12-11 09:12:00');

        $this->travelTo($written);

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $body = implode("\n", ['First line', '    indented', '']);
        $message = $this->domain(InboxesApi::class)->send($chat->id, $body);

        $menu = $this->open($message->id, $actor)->get()->toArray();
        $groups = $menu['groups'];

        $this->assertSame($written->toIso8601String(), $menu['at']);
        $this->assertSame(['reply', 'quote', 'react'], array_column($groups[0]['items'], 'key'));
        $this->assertCount(count(Reaction::cases()), $groups[0]['items'][2]['items']);
        $this->assertSame('chat.react', $groups[0]['items'][2]['items'][0]['action']['type']);
        $this->assertSame(Reaction::cases()[0]->value, $groups[0]['items'][2]['items'][0]['action']['reaction']);
        $this->assertSame('chat.copy', $groups[1]['items'][0]['action']['type']);
    }

    public function test_a_message_is_pinned_at_the_top_with_its_first_sentence(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $message = $this->domain(InboxesApi::class)->send(
            $chat->id,
            "Start with **version 1.5** first. The rest waits.\n\nBye",
        );

        $groups = array_column($this->open($message->id, $actor)->get()->toArray()['groups'], 'items', 'key');

        $this->post($groups['pin'][0]['action']['page']['href'])->assertRedirect();

        $this->assertDatabaseHas('chat_pins', [
            'destination' => "message:{$message->id}",
            'text' => 'Start with version 1.5 first.',
        ]);
    }

    public function test_a_message_in_a_hidden_or_foreign_chat_gives_its_menu_and_one_that_is_gone_none(): void
    {
        $member = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$member]);
        $message = $this->domain(InboxesApi::class)->send($chat->id, 'Hello');

        $this->assertTrue($this->open($message->id, $this->newActor())->isDefined());

        $this->dispatch(new HideInboxCommand($chat->id));

        $this->assertTrue($this->open($message->id, $member)->isDefined());
        $this->assertTrue($this->open('01jd8x0g9m3qz6v4k2t7r5w1ca', $member)->isEmpty());
    }

    public function test_a_writer_can_draft_from_words_of_a_message_without_its_quote(): void
    {
        $writer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$writer]);
        $message = $inboxes->send($chat->id, "> Quoted message\n\nBlocked again");

        $groups = array_column($this->open($message->id, $writer)->get()->toArray()['groups'], 'items', 'key');

        $this->assertSame(
            ['phrase' => 'Blocked again', 'type' => 'chat.automate-message'],
            $groups['automation'][0]['action'],
        );

        $quoted = $inboxes->send($chat->id, '> Quoted message');
        $quotedGroups = $this->open($quoted->id, $writer)->get()->toArray()['groups'];
        $reader = $this->newActor();
        $this->dispatch(new AddInboxMemberCommand($chat->id, $reader->actorId(), InboxAccess::Read));
        $readerMenu = $this->asActor($reader, fn (): MenuData => $this->open($message->id, $reader)->get());
        $readerGroups = $readerMenu->toArray()['groups'];

        $this->assertNotContains('automation', array_column($quotedGroups, 'key'));
        $this->assertNotContains('automation', array_column($readerGroups, 'key'));
    }

    public function test_the_menu_reply_names_the_message_and_the_conversation_sends_its_controls_once(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
        $message = $this->domain(InboxesApi::class)->send($chat->id, 'Hello');
        $target = MessageMenu::KEY.'/'.$message->id;

        $this->get(
            "/chats/{$chat->id}?menuTarget={$target}&menuOpening=first",
        )->assertInertia(fn (AssertableInertia $page) => $page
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
        $request = new MenuRequest(MessageMenu::KEY, $messageId, $actor);

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
