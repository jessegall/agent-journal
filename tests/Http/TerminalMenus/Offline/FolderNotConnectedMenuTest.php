<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Offline\FolderNotConnectedMenu;

#[TerminalMenuTest(FolderNotConnectedMenu::class)]
final class FolderNotConnectedMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(FolderNotConnectedMenu::class)->toMenuResponse();

        $this->assertSame('folder-not-connected', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.folder_not_connected_menu.title'), $response->title);
    }

    public function test_it_shows_how_to_connect_the_folder_and_offers_close_and_quit(): void
    {
        $sections = app(FolderNotConnectedMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'text', 'keys'], $this->typesOf($sections));
        $this->assertEquals([new Close()->hint(), new Quit()->hint()], $sections[2]->keys);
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
