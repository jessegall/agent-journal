<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Http\Menus\Actions\OpenChatMenuActionData;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatMenu::class)]
final class ChatMenuTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_chat_offers_the_favorites_first_then_its_new_name_the_archive_and_delete_after_a_question(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        [$open, $cards, $related, $tab, $delete] = $this->open($chat->id)->get()->toArray()['groups'];

        $page = $delete['items'][0]['action']['page'];
        $opening = $open['items'][0]['action'];
        $expected = [
            __('chat.chat_actions.add_to_favorites'),
            __('chat.users.label'),
            __('core.frontend.words.rename'),
            __('chat.pin_form.label'),
            __('chat.chat_actions.archive'),
        ];
        $actual = array_column($related['items'], 'label');

        $this->assertSame(
            $expected,
            $actual,
        );

        $this->assertSame(['star', 'users', 'pencil', 'link', 'records'], array_column($related['items'], 'icon'));
        $this->assertSame(['pin', 'close', 'tab'], array_column($tab['items'], 'icon'));
        $this->assertSame('trash', $delete['items'][0]['icon']);
        $this->assertSame(['chat' => $chat->id, 'type' => OpenChatMenuActionData::TYPENAME], $opening);
        $this->assertSame(
            ReaderActionAddress::of(AddFavoriteChatCommand::class, $chat->id, ReaderActionAddress::QUIET),
            $related['items'][0]['action']['page']['href'],
        );
        $this->assertSame(
            ReaderActionAddress::of(ArchiveInboxCommand::class, $chat->id, [
                'notice' => __('chat.chat_actions.archived'),
            ]),
            $related['items'][4]['action']['page']['href'],
        );

        $this->assertSame(
            [
                __('chat.chat_actions.pin_tab'),
                __('chat.chat_actions.close_tab'),
                __('chat.chat_actions.close_other_tabs'),
            ],
            array_column($tab['items'], 'label'),
        );

        $this->assertSame(
            [route('chats.integrations', $chat->id), route('chats.settings', $chat->id)],
            array_column($cards['items'], 'key'),
        );
        $this->assertSame(
            ReaderActionAddress::of(PinChatCommand::class, $chat->id, ReaderActionAddress::QUIET),
            $tab['items'][0]['action']['page']['href'],
        );
        $this->assertSame('chat.set-tab-pin', $tab['items'][0]['action']['type']);
        $this->assertTrue($tab['items'][0]['action']['isPinned']);
        $this->assertSame(
            ReaderActionAddress::of(DeleteInboxCommand::class, $chat->id, [
                'notice' => __('chat.chat_actions.deleted'),
            ]),
            $page['href'],
        );
        $this->assertSame(__('chat.chat_actions.delete_question'), $page['confirm']);
        $this->assertSame(__('chat.chat_actions.delete_line'), $page['confirmLine']);
    }

    public function test_pin_a_link_pins_the_address_at_the_top_and_names_the_field_that_is_wrong(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $forms = $this->open($chatId)->get()->forms;
        $form = array_find($forms, static fn ($one): bool => $one->title === __('chat.pin_form.label'));

        $this->withExceptionHandling()
            ->post($form->url, ['destination' => 'example', 'text' => 'The new page'])
            ->assertSessionHasErrors(['destination']);

        $this->post($form->url, ['destination' => 'https://example.com', 'text' => 'The new page'])->assertRedirect();

        $this->assertDatabaseHas('chat_pins', ['inbox_id' => $chatId, 'text' => 'The new page']);
    }

    public function test_a_member_of_the_chat_of_another_is_offered_no_rename_and_no_delete(): void
    {
        $member = $this->newActor();
        $chat = $this->openInbox('Shared', [$this->actor(), $member]);

        $this->current()->actAs($member);

        $groups = $this->open($chat->id)->get()->toArray()['groups'];
        $labels = collect($groups)->pluck('items')->collapse()->pluck('label')->all();

        $this->assertContains(__('chat.pin_form.label'), $labels);
        $this->assertNotContains(__('core.frontend.words.rename'), $labels);
        $this->assertNotContains(__('core.frontend.words.delete'), $labels);
    }

    public function test_an_archived_chat_offers_to_come_back(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->dispatch(new ArchiveInboxCommand($chat->id));

        [, , $related] = $this->open($chat->id)->get()->toArray()['groups'];

        $this->assertSame(
            ReaderActionAddress::of(UnarchiveInboxCommand::class, $chat->id, [
                'notice' => __('chat.chat_actions.unarchived'),
            ]),
            $related['items'][4]['action']['page']['href'],
        );
    }

    public function test_a_favorite_offers_to_be_taken_off_the_favorites(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $request = new MenuRequest(ChatMenu::KEY, $chat->id, $actor);
        [, , $related] = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];

        $this->assertSame(__('chat.chat_actions.remove_from_favorites'), $related['items'][0]['label']);
        $this->assertSame(
            ReaderActionAddress::of(RemoveFavoriteChatCommand::class, $chat->id, ReaderActionAddress::QUIET),
            $related['items'][0]['action']['page']['href'],
        );
    }

    public function test_a_pinned_tab_offers_to_be_unpinned(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->dispatch(new PinChatCommand($chat->id));

        $request = new MenuRequest(ChatMenu::KEY, $chat->id, $actor);
        [, , , $tab] = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];

        $this->assertSame(__('chat.chat_actions.unpin_tab'), $tab['items'][0]['label']);
        $this->assertSame(
            ReaderActionAddress::of(UnpinChatCommand::class, $chat->id, ReaderActionAddress::QUIET),
            $tab['items'][0]['action']['page']['href'],
        );
        $this->assertFalse($tab['items'][0]['action']['isPinned']);
    }

    public function test_a_chat_that_is_gone_has_no_menu(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->dispatch(new DeleteInboxCommand($chat->id));

        $this->assertTrue($this->open($chat->id)->isEmpty());
    }

    /**
     * The menu of the chat, as the signed-in actor opens it.
     *
     * @param  string  $chatId
     * @return Option<MenuData>
     */
    private function open(string $chatId): Option
    {
        $request = new MenuRequest(ChatMenu::KEY, $chatId, $this->current()->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
