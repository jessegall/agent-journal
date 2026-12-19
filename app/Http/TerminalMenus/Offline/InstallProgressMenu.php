<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The steps of an install on a machine or a server.
 */
#[Pregenerated('installer/menus/install-progress.json')]
final class InstallProgressMenu extends InstallStepsMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-progress';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            Menu::step(__('core.terminal_texts.install.step_preparing'), '{state.step_preparing}'),
            Menu::step(__('core.terminal_texts.install.step_downloading'), '{state.step_downloading}'),
            Menu::step(__('core.terminal_texts.install.step_installing'), '{state.step_installing}'),
            Menu::step(__('core.terminal_texts.install.step_database'), '{state.step_database}'),
        ];
    }
}
