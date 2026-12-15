<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * Asks on this machine before the folder's files replace the journal's.
 */
#[Pregenerated('resources/terminal/transfer/confirm-send.json')]
final class ConfirmSendMenu extends TransferConfirmMenu
{
    #[Override]
    public static function key(): string
    {
        return 'confirm-send';
    }

    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.confirm_send_menu';
    }

    #[Override]
    protected function title(): string
    {
        return $this->text('title');
    }

    #[Override]
    protected function sections(): array
    {
        return $this->confirmSections($this->text('consequence'), $this->item('keep'), $this->item('move'));
    }
}
