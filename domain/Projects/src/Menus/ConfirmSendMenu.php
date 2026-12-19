<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * Confirms on this machine before the folder's files replace the journal's.
 */
#[Pregenerated('domain/Projects/resources/terminal/transfer/confirm-send.json')]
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
        return 'projects.menus.confirm_send';
    }
}
