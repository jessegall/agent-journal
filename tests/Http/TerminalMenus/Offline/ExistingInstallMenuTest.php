<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Offline\ExistingInstallMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExistingInstallMenu::class)]
final class ExistingInstallMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(ExistingInstallMenu::class)->toMenuResponse();

        $this->assertSame('install-existing', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.existing_install_menu.title'), $response->title);
    }

    public function test_the_safe_choice_comes_first(): void
    {
        $sections = app(ExistingInstallMenu::class)->toMenuResponse()->sections;
        $choices = $sections[3];
        $actual = array_column(array_map($this->describe(...), $sections), 'type');

        $this->assertEquals(['header', 'text', 'notice', 'list', 'keys'], $actual);

        $this->assertEquals($this->selectionsOf([
            MenuAction::goBack(),
            MenuAction::goOn(),
        ]), array_map($this->itemSelection(...), $choices->items));

        $this->assertEquals([MenuAction::move()->hint(), MenuAction::choose()->hint(), MenuAction::goBack()->hint()], $sections[4]->keys);
        $this->assertSame(MenuRole::Warning, $sections[2]->role);
    }

    /**
     * The type of a section.
     *
     * @param  object  $section
     * @return array<string, string>
     */
    private function describe(object $section): array
    {
        return ['type' => $section->type];
    }

    /**
     * The terminal data of what choosing a row does.
     *
     * @param  object  $item
     * @return MenuSelectionData
     */
    private function itemSelection(object $item): MenuSelectionData
    {
        return $item->onSelect;
    }

    /**
     * The terminal data of the actions, as a row or key of the screen carries them.
     *
     * @param  list<MenuAction>  $actions
     * @return list<MenuSelectionData>
     */
    private function selectionsOf(array $actions): array
    {
        return array_map($this->selectionOf(...), $actions);
    }

    /**
     * The terminal data of one action.
     *
     * @param  MenuAction  $action
     * @return MenuSelectionData
     */
    private function selectionOf(MenuAction $action): MenuSelectionData
    {
        return $action->selection();
    }
}
