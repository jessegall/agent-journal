<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use Override;

/**
 * Confirms on this machine before the journal's files replace the folder's.
 */
#[TerminalKey('confirm-get')]
#[Pregenerated('domain/Projects/resources/terminal/transfer/confirm-get.json')]
final class ConfirmGetMenu extends TransferConfirmMenu
{
    #[Override]
    protected function textPrefix(): string
    {
        return 'projects.menus.confirm_get';
    }
}
