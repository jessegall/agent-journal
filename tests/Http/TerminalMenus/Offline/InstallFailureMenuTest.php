<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\ToggleLog;
use App\Http\TerminalMenus\Actions\TryAgain;
use App\Http\TerminalMenus\Offline\InstallFailureMenu;

#[TerminalMenuTest(InstallFailureMenu::class)]
final class InstallFailureMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallFailureMenu::class)->toMenuResponse();

        $this->assertSame('install-failure', $response->key);
        $this->assertSame('{state.failed_title}', $response->title);
    }

    public function test_it_shows_the_failure_and_offers_to_try_again_show_its_details_under_it_or_quit(): void
    {
        $sections = app(InstallFailureMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'notice', 'notice', 'list', 'details', 'keys'], $this->typesOf($sections));
        $this->assertSame($this->selectionsOf([new TryAgain()]), array_map($this->selectionOf(...), $sections[3]->items));
        $this->assertEquals([new TryAgain()->hint(), new ToggleLog()->hint(), new Quit()->hint()], $sections[5]->keys);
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
