<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Http\Menus\Actions\OpenSearchMenuActionData;
use App\Http\Menus\Enums\MenuItemDisplay;
use Domain\Chat\Http\Menus\Actions\OpenChatMenuActionData;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Chat\Http\Menus\OpenChatMenuExtension;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(OpenChatMenuExtension::class)]
final class OpenChatMenuExtensionTest extends EngineTestCase
{
    public function test_open_chat_stands_under_the_search_in_the_menu_of_a_page(): void
    {
        $this->actor();

        $mark = 'page/'.rawurlencode('/chats');

        $this->get("/chats?menuTarget={$mark}&menuOpening=first")->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('menuReply', $this->assertMenu(...)),
        );
    }

    public function test_the_page_of_a_chat_offers_to_undock_that_chat(): void
    {
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $mark = rawurlencode(ChatMenu::KEY).'/'.$chat->id;
        $address = route('chats.show', $chat->id, false);

        $this->get("{$address}?menuTarget={$mark}&menuOpening=first")->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('menuReply', fn (AssertableInertia $reload) => $reload
                ->where('menuReply.menu.groups.0.key', 'open')
                ->where('menuReply.menu.groups.0.items.0.label', __('chat.frontend.open_chat.undock'))
                ->where('menuReply.menu.groups.0.items.0.action.chat', $chat->id)
                ->where('menuReply.menu.groups.0.items.0.display', MenuItemDisplay::WideWindow->value)),
        );
    }

    /**
     * Checks that Open chat, about no chat in particular, stands below the search in the last group, whatever other domains
     * put there.
     */
    private function assertMenu(AssertableInertia $reload): AssertableInertia
    {
        return $reload->where('menuReply.menu.groups', static function (Collection $groups): bool {
            $actions = array_column($groups->last()['items'], 'action');
            $types = array_column($actions, 'type');
            $expected = [OpenSearchMenuActionData::TYPENAME, OpenChatMenuActionData::TYPENAME];

            return array_values(array_intersect($types, $expected)) === $expected
                && array_column($actions, 'chat') === [null];
        });
    }
}
