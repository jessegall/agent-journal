<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Offline\InstallLocationMenu;

#[TerminalMenuTest(InstallLocationMenu::class)]
final class InstallLocationMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallLocationMenu::class)->toMenuResponse();

        $this->assertSame('install-location', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.install_location_menu.title'), $response->title);
    }

    public function test_it_reads_the_folder_and_the_address_and_moves_on_or_back(): void
    {
        $sections = app(InstallLocationMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'field', 'field', 'keys'], $this->typesOf($sections));
        $this->assertEquals([new Next()->hint(), new GoOn()->hint(), new GoBack()->hint()], $sections[3]->keys);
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
