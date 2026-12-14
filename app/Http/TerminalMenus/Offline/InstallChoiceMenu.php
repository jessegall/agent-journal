<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A question of the installer about the folder chosen: what stands there, and the choices with the safe one first.
 */
abstract class InstallChoiceMenu extends TerminalMenu
{
    /**
     * What the question is about, a line each.
     *
     * @return list<string>
     */
    abstract protected function lines(): array;

    /**
     * The choices by their key, the safe one first, as the cursor starts there.
     *
     * @return array<string, string>
     */
    abstract protected function choices(): array;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $choices = $this->choices();
        $choiceItems = array_map(self::choiceItemOf(...), array_keys($choices), $choices);

        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_choice_menu.line')),
            Menu::text($this->lines()),
            Menu::list('choices', $choiceItems),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_choice_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_choice_menu.choose'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_choice_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_choice_menu.back'),
                ]),
            ]),
        ];
    }

    /**
     * A choice as a list item.
     */
    private static function choiceItemOf(string $key, string $label): ListPageItemData
    {
        return ListPageItemData::of($key, $label, Icon::Terminal, '');
    }
}
