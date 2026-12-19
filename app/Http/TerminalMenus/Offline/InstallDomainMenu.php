<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Engine\Options\Option;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The domain users reach a journal on a server at, typed by its owner, with why the installer refused the last one.
 */
#[Pregenerated('installer/menus/install-domain.json')]
final class InstallDomainMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-domain';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.install_domain_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $placeholder = __('core.terminal_menus.offline.install_domain_menu.placeholder');
        $label = __('core.terminal_menus.offline.install_domain_menu.domain');

        return [
            Menu::header($this->title(), __('core.terminal_menus.offline.install_domain_menu.line')),
            Menu::stateField('domain', $label, Option::fromValue($placeholder)),
            Menu::keys([new GoOn(), new GoBack()]),
        ];
    }
}
