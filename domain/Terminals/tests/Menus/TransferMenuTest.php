<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Domain\Terminals\Menus\TransferMenu;

#[TerminalMenuTest(TransferMenu::class)]
final class TransferMenuTest extends EngineTestCase
{
    public function test_a_step_with_items_to_choose_offers_enter_and_back(): void
    {
        $items = [TerminalMenuItemData::of('file', 'a.txt')];
        $menu = new TransferMenu('Send', 'line', [Menu::list('files', $items)], ['id' => '7'], new Some('/terminal/menus/v1/transfer'));

        $screen = $menu->toMenuResponse();

        $this->assertSame('transfer', $screen->key);
        $this->assertSame('Send', $screen->title);
        $this->assertSame(['id' => '7'], $screen->values);
        $this->assertSame('/terminal/menus/v1/transfer', $screen->refreshAddress->get());
        $this->assertSame(['header', 'list', 'keys'], array_column($screen->sections, 'type'));

        $expected = [
            MenuAction::choose()->hint()->label,
            MenuAction::goBack()->hint()->label,
        ];

        $actual = array_column($screen->sections[2]->keys, 'label');

        $this->assertSame($expected, $actual);
    }

    public function test_a_step_with_nothing_to_choose_offers_only_back(): void
    {
        $steps = [Menu::spinner('comparing', 'Comparing'), Menu::report('result', [])];

        $screen = new TransferMenu('Send', 'line', $steps, [])->toMenuResponse();

        $this->assertTrue($screen->refreshAddress->isEmpty());
        $this->assertSame([MenuAction::goBack()->hint()->label], array_column($screen->sections[3]->keys, 'label'));
    }

    public function test_a_button_counts_as_something_to_choose(): void
    {
        $screen = new TransferMenu('Send', 'line', [Menu::button('start', 'Start')], [])->toMenuResponse();

        $expected = [
            MenuAction::choose()->hint()->label,
            MenuAction::goBack()->hint()->label,
        ];

        $actual = array_column($screen->sections[2]->keys, 'label');

        $this->assertSame($expected, $actual);
    }
}
