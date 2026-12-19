<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use Override;

/**
 * Confirms on this machine before the journal's files replace the folder's.
 */
#[Pregenerated('domain/Projects/resources/terminal/transfer/confirm-get.json')]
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
        return 'projects.menus.confirm_get';
    }
}
