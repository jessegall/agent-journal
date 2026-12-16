<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Offline\InstallGuideMenu;

#[TerminalMenuTest(InstallGuideMenu::class)]
final class InstallGuideMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallGuideMenu::class)->toMenuResponse();

        $this->assertSame('install-guide', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.install_guide_menu.title'), $response->title);
    }

    public function test_it_offers_to_go_on_or_close_the_guide(): void
    {
        $sections = app(InstallGuideMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'text', 'list', 'keys'], $this->typesOf($sections));

        $this->assertSame($this->selectionsOf([
            new GoOn(),
            new Close(),
        ]), array_map($this->selectionOf(...), $sections[2]->items));

        $this->assertEquals([new Move()->hint(), new Choose()->hint(), new Quit()->hint()], $sections[3]->keys);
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

    /**
     * The terminal data of what choosing a row does.
     *
     * @param  object  $item
     * @return array<string, mixed>
     */
    private function selectionOf(object $item): array
    {
        return $item->onSelect;
    }

    /**
     * The terminal data of the actions.
     *
     * @param  list<MenuAction>  $actions
     * @return list<array<string, mixed>>
     */
    private function selectionsOf(array $actions): array
    {
        return array_map(static fn (MenuAction $action): array => $action->selection(), $actions);
    }
}
