<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * The installer names the work agents have in the journal it would delete, and asks a second time.
 */
#[Pregenerated('installer/menus/install-review.json')]
final class InstallReviewMenu extends InstallChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-review';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('core.terminal_menus.offline.install_review_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lines(): array
    {
        return [
            '{state.existing_work}',
            __('core.terminal_menus.offline.install_review_menu.deleted'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choices(): array
    {
        return [
            'keep' => __('core.terminal_menus.offline.install_review_menu.keep'),
            'delete' => __('core.terminal_menus.offline.install_review_menu.delete'),
        ];
    }
}
