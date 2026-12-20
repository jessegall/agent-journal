<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use Override;

/**
 * Confirms on this machine before the folder's files replace the journal's.
 */
#[TerminalKey('confirm-send')]
#[Pregenerated('domain/Projects/resources/terminal/transfer/confirm-send.json')]
final class ConfirmSendMenu extends TransferConfirmMenu
{
    #[Override]
    protected function textPrefix(): string
    {
        return 'projects.menus.confirm_send';
    }
}
