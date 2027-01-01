<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Terminals\Http\Menus\CopyTerminalCommandChatMenuExtension;
use Domain\Terminals\Tests\Concerns\GoesOnWithoutTerminals;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CopyTerminalCommandChatMenuExtension::class)]
final class CopyTerminalCommandChatMenuExtensionTest extends EngineTestCase
{
    use GoesOnWithoutTerminals;
    use SeedsInbox;

    public function test_the_menu_of_a_chat_that_goes_on_without_a_terminal_copies_the_command(): void
    {
        $chat = $this->chatGoneOnWithoutTerminal();
        $item = $this->copyItemOf($chat->inbox_id);

        $this->assertNotNull($item);
        $this->assertSame(__('terminals.chat_notice.copy_command'), $item->label);
        $this->assertInstanceOf(CopyTextMenuActionData::class, $item->action->get());
        $this->assertSame("journal chat {$chat->inbox_id}", $item->action->get()->text);
    }

    public function test_the_menu_of_another_chat_has_no_command(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->assertNull($this->copyItemOf($chat->id));
    }

    /**
     * The item that copies the command in the menu of the chat; null without one.
     */
    private function copyItemOf(string $inboxId): MenuItemData|null
    {
        $request = new MenuRequest(ChatMenu::KEY, $inboxId, $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();

        return collect($menu->groups)
            ->flatMap(static fn ($group): array => $group->items)
            ->first(static fn (MenuItemData $item): bool => $item->key === 'copy-terminal-command');
    }
}
