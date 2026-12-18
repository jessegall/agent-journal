<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Terminals\Menus\TerminalChatsMenu;

#[TerminalMenuTest(TerminalChatsMenu::class)]
final class TerminalChatsMenuTest extends EngineTestCase
{
    public function test_the_screen_lists_the_chats_as_given_and_reads_itself_again(): void
    {
        $items = [
            TerminalMenuItemData::withoutAddress('chat-2', 'Ada', Icon::Terminal),
            TerminalMenuItemData::withoutAddress('chat-1', 'Grace', Icon::Terminal),
        ];

        $screen = new TerminalChatsMenu('Journal', $items)->toMenuResponse();

        $this->assertSame('chats', $screen->key);
        $this->assertSame(__('terminals.menus.chats.title'), $screen->title);
        $this->assertSame(TerminalChatsMenu::ADDRESS, $screen->refreshAddress->get());
        $this->assertSame(['header', 'list', 'text', 'keys'], array_column($screen->sections, 'type'));
        $this->assertSame(['chat-2', 'chat-1'], array_column($screen->sections[1]->items, 'key'));
    }

    public function test_the_keys_move_continue_and_go_back(): void
    {
        $screen = new TerminalChatsMenu('Journal', [])->toMenuResponse();

        $labels = [
            new Move()->label(),
            new GoOn()->label(),
            new GoBack()->label(),
        ];

        $this->assertSame($labels, array_column($screen->sections[3]->keys, 'label'));
    }
}
