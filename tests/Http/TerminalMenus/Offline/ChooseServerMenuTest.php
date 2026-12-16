<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\ChooseServer;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Offline\ChooseServerMenu;

#[TerminalMenuTest(ChooseServerMenu::class)]
final class ChooseServerMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(ChooseServerMenu::class)->toMenuResponse();

        $this->assertSame('choose-server', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.choose_server_menu.title'), $response->title);
    }

    public function test_it_repeats_one_item_for_each_linked_journal_and_offers_move_choose_and_quit(): void
    {
        $sections = app(ChooseServerMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'list', 'keys'], $this->typesOf($sections));
        $this->assertSame('servers', $sections[1]->repeatFor->get());
        $this->assertSame(new ChooseServer('{row.name}')->selection(), $sections[1]->items[0]->onSelect);
        $this->assertEquals([new Move()->hint(), new Choose()->hint(), new Quit()->hint()], $sections[2]->keys);
    }

    /**
     * The type of each section.
     *
     * @param  list<object>  $sections
     * @return list<string>
     */
    private function typesOf(array $sections): array
    {
        return array_map($this->typeOf(...), $sections);
    }

    /**
     * The type of one section.
     */
    private function typeOf(object $section): string
    {
        return $section->type;
    }
}
