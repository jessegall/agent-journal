<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\InstallDocker;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\ShowDockerGuide;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Offline\InstallDockerMenu;

#[TerminalMenuTest(InstallDockerMenu::class)]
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

        $this->assertSame($this->selectionsOf([
            new InstallDocker(),
            new ShowDockerGuide(),
        ]), array_map($this->selectionOf(...), $sections[2]->items));

        $this->assertEquals(Menu::keys([new Move(), new Choose(), new Quit()]), $sections[3]);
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
