<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\GoOn;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The installer found a journal in the folder chosen: its name and folder, and whether it changed since it was looked at.
 */
#[Pregenerated('installer/menus/install-existing.json')]
final class ExistingInstallMenu extends InstallChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-existing';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.existing_install_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lines(): array
    {
        return [
            '{state.existing_folder}',
        ];
    }

    /**
     * That the journal in the folder changed while the person looked, in Warning; nothing while it did not.
     */
    #[Override]
    protected function notices(): array
    {
        return [
            Menu::notice(PageNoticeData::of(Icon::Terminal, '{state.existing_notice}', ''), MenuRole::Warning),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.existing_install_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            $this->item('another')->onSelect(new GoBack()),
            $this->item('replace')->onSelect(new GoOn()),
        ];
    }
}
