<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Offline\InstallDockerMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallDockerMenu::class)]
final class InstallDockerMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallDockerMenu::class)->toMenuResponse();

        $this->assertSame('install-docker', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.install_docker_menu.title'), $response->title);
    }

    public function test_it_offers_to_install_docker_or_read_its_guide(): void
    {
        $sections = app(InstallDockerMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'text', 'list', 'keys'], $this->typesOf($sections));

        $expected = $this->selectionsOf([MenuAction::installDocker(), MenuAction::showDockerGuide()]);

        $actual = array_map($this->selectionOf(...), $sections[2]->items);

        $this->assertEquals($expected, $actual);

        $this->assertEquals(Menu::keys([MenuAction::move(), MenuAction::choose(), MenuAction::quit()]), $sections[3]);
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
     * @return MenuSelectionData
     */
    private function selectionOf(object $item): MenuSelectionData
    {
        return $item->onSelect;
    }

    /**
     * The terminal data of the actions.
     *
     * @param  list<MenuAction>  $actions
     * @return list<MenuSelectionData>
     */
    private function selectionsOf(array $actions): array
    {
        return array_map(static fn (MenuAction $action): MenuSelectionData => $action->selection(), $actions);
    }
}
