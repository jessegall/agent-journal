<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\Data\CreationFieldData;
use App\Http\Enums\CreationFieldType;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Sections\MenuFieldData;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The installer's question where the journal goes: its folder and its web address, filled in by the installer.
 */
#[Pregenerated('installer/menus/install-location.json')]
final class InstallLocationMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-location';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_location_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_location_menu.line')),
            self::stateField('folder', __('core.terminal_menus.offline.install_location_menu.folder')),
            self::stateField('address', __('core.terminal_menus.offline.install_location_menu.address')),
            Menu::button('continue', __('core.terminal_menus.offline.install_location_menu.continue')),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_location_menu.tab'),
                    'label' => __('core.terminal_menus.offline.install_location_menu.next'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_location_menu.enter'),
                    'label' => __('core.terminal_menus.offline.install_location_menu.continue_key'),
                ]),
                MenuKeyData::from([
                    'key' => __('core.terminal_menus.offline.install_location_menu.escape'),
                    'label' => __('core.terminal_menus.offline.install_location_menu.back'),
                ]),
            ]),
        ];
    }

    /**
     * A text field whose value the installer fills from its own state of the same name.
     */
    private static function stateField(string $name, string $label): MenuFieldData
    {
        $field = CreationFieldData::from([
            'name' => $name,
            'label' => $label,
            'type' => CreationFieldType::Text,
            'placeholder' => null,
            'value' => "{state.{$name}}",
        ]);

        return Menu::fieldWithError($field, "{state.{$name}_error}");
    }
}
