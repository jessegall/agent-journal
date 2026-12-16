<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuHeaderData;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * How to get Docker running by hand on this machine, filled in by the installer for its system.
 */
#[Pregenerated('installer/menus/install-guide.json')]
final class InstallGuideMenu extends ChoiceListMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-guide';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.install_guide_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function header(): MenuHeaderData
    {
        return Menu::header('{state.guide_title}', $this->text('line'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lead(): MenuSection
    {
        return Menu::lead(['{state.guide_text}', '{state.guide_address}', '{state.guide_then}']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listName(): string
    {
        return 'guide';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('go_on')->onSelect(new GoOn()),
            $this->item('close')->onSelect(new Close()),
        ];
    }
}
