<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\Start;
use App\Http\TerminalMenus\Offline\InstallMenu;

#[TerminalMenuTest(InstallMenu::class)]
final class InstallMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallMenu::class)->toMenuResponse();

        $this->assertSame('install', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.install_menu.title'), $response->title);
    }

    public function test_it_greets_and_offers_to_start_or_quit(): void
    {
        $sections = app(InstallMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['mark', 'header', 'text', 'keys'], $this->typesOf($sections));
        $this->assertEquals([new Start()->hint(), new Quit()->hint()], $sections[3]->keys);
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
