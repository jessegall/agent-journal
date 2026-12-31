<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\InstallFailureMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallFailureMenu::class)]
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

        $expected = $this->selectionsOf([MenuAction::tryAgain()]);

        $this->assertEquals($expected, array_map($this->selectionOf(...), $sections[3]->items));
        $this->assertEquals([MenuAction::tryAgain()->hint(), MenuAction::toggleLog()->hint(), MenuAction::quit()->hint()], $sections[5]->keys);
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
