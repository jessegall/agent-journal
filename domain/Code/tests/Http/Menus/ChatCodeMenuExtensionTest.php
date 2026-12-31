<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Code\Http\Menus\ChatCodeMenuExtension;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatCodeMenuExtension::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatCodeMenuExtensionTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_menu_of_a_chat_leads_to_its_code(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $mark = rawurlencode(ChatMenu::KEY).'/'.$chat->id;
        $address = route('chats.show', $chat->id, false);

        $this->get("{$address}?menuTarget={$mark}&menuOpening=first")->assertInertia(
            static fn (AssertableInertia $page) => $page->reloadOnly(
                'menuReply',
                static fn (AssertableInertia $reload) => $reload
                    ->where('menuReply.menu.groups.1.key', 'open')
                    ->where('menuReply.menu.groups.1.items.1.action.page.href', route('code.chat', $chat->id)),
            ),
        );
    }
}
