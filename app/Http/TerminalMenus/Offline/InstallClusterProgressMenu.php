<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * The steps of an install in a Kubernetes cluster.
 */
#[Pregenerated('installer/menus/install-cluster-progress.json')]
final class InstallClusterProgressMenu extends InstallStepsMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-cluster-progress';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            Menu::step($this->text('images'), '{state.step_images}'),
            Menu::step($this->text('data'), '{state.step_data}'),
            Menu::step($this->text('schema'), '{state.step_schema}'),
            Menu::step($this->text('serve'), '{state.step_serve}'),
        ];
    }
}
