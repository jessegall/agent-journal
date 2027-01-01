<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Http\Menus\Actions\OpenChatMenuActionData;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatMenu::class)]
final class ChatMenuOfDomainsTest extends EngineTestCase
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
        $this->assertSame(['pin', 'close', 'close'], array_column($tab['items'], 'icon'));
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
                __('chat.chat_actions.close_all_tabs'),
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
        $this->assertSame(__('chat.chat_actions.delete_question', ['name' => $chat->label]), $page['confirm']);
        $this->assertSame(__('chat.chat_actions.delete_line'), $page['confirmLine']);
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
