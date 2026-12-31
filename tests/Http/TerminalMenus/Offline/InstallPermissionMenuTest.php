<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuSelectionData;
use App\Http\TerminalMenus\Offline\InstallPermissionMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallPermissionMenu::class)]
final class InstallPermissionMenuTest extends EngineTestCase
{
    public function test_it_is_the_screen_of_its_key_and_title(): void
    {
        $response = app(InstallPermissionMenu::class)->toMenuResponse();

        $this->assertSame('install-permission', $response->key);
        $this->assertSame(__('core.terminal_menus.offline.install_permission_menu.title'), $response->title);
    }

    public function test_it_offers_to_go_back_or_continue(): void
    {
        $sections = app(InstallPermissionMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['header', 'text', 'list', 'keys'], $this->typesOf($sections));

        $expected = $this->selectionsOf([MenuAction::goBack(), MenuAction::goOn()]);

        $actual = array_map($this->selectionOf(...), $sections[2]->items);

        $this->assertEquals($expected, $actual);

        $this->assertEquals([MenuAction::move()->hint(), MenuAction::choose()->hint(), MenuAction::goBack()->hint()], $sections[3]->keys);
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
