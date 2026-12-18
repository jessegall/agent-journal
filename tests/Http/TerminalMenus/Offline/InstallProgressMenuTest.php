<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\ToggleLog;
use App\Http\TerminalMenus\Offline\InstallProgressMenu;

#[TerminalMenuTest(InstallProgressMenu::class)]
final class InstallProgressMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallProgressMenu::class)->toMenuResponse();

        $this->assertSame('install-progress', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.install_progress_menu.title'), $response->title);
    }

    public function test_it_shows_the_steps_and_the_current_work_and_toggles_the_log(): void
    {
        $sections = app(InstallProgressMenu::class)->toMenuResponse()->sections;

        $this->assertSame([
            'header',
            'steps',
            'space',
            'progress',
            'space',
            'details',
            'keys',
        ], $this->typesOf($sections));

        $this->assertEquals([new ToggleLog()->hint(), new Quit()->hint()], $sections[6]->keys);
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
