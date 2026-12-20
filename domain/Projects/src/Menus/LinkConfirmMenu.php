<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use Override;

/**
 * Shown while a link line waits for the owner to confirm the folder on the project page; it ends by itself once the
 * journal answers, and Esc stops the link.
 */
#[TerminalKey('link-confirm')]
#[Pregenerated('domain/Projects/resources/terminal/offline/link-confirm.json')]
final class LinkConfirmMenu extends FolderQuestionMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'projects.menus.link_confirm';
    }
}
