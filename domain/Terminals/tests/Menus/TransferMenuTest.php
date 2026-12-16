<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Menus;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use Domain\Terminals\Menus\TransferMenu;
use PhpOption\None;
use PhpOption\Some;

#[TerminalMenuTest(TransferMenu::class)]
final class TransferMenuTest extends EngineTestCase
{
    public function test_a_step_with_items_to_choose_offers_enter_and_back(): void
    {
        $items = [TerminalMenuItemData::of('file', 'a.txt', Icon::Terminal, '')];
        $menu = new TransferMenu('Send', 'line', [Menu::list('files', $items)], new Some('/terminal/menus/v1/transfer'), ['id' => '7']);

        $screen = $menu->toMenuResponse();

        $this->assertSame('transfer', $screen->key);
        $this->assertSame('Send', $screen->title);
        $this->assertSame(['id' => '7'], $screen->values);
        $this->assertSame('/terminal/menus/v1/transfer', $screen->refreshAddress->get());
        $this->assertSame(['header', 'list', 'keys'], array_column($screen->sections, 'type'));

        $this->assertSame([
            new Choose()->label(),
            new GoBack()->label(),
        ], array_column($screen->sections[2]->keys, 'label'));
    }

    public function test_a_step_with_nothing_to_choose_offers_only_back(): void
    {
        $steps = [
            Menu::spinner('comparing', 'Comparing'),
            Menu::report('result', []),
        ];

        $screen = new TransferMenu('Send', 'line', $steps, None::create(), [])->toMenuResponse();

        $this->assertTrue($screen->refreshAddress->isEmpty());
        $this->assertSame([new GoBack()->label()], array_column($screen->sections[3]->keys, 'label'));
    }

    public function test_a_button_counts_as_something_to_choose(): void
    {
        $screen = new TransferMenu('Send', 'line', [Menu::button('start', 'Start')], None::create(), [])->toMenuResponse();

        $this->assertSame([
            new Choose()->label(),
            new GoBack()->label(),
        ], array_column($screen->sections[2]->keys, 'label'));
    }
}
