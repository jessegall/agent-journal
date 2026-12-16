<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * Confirms on this machine before the journal's files replace the folder's.
 */
#[Pregenerated('resources/terminal/transfer/confirm-get.json')]
final class ConfirmGetMenu extends TransferConfirmMenu
{
    #[Override]
    public static function key(): string
    {
        return 'confirm-get';
    }

    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.confirm_get_menu';
    }

    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    #[Override]
    protected function sections(): array
    {
        return $this->confirmSections($this->text('consequence'), $this->item('keep'), $this->item('move'));
    }
}
