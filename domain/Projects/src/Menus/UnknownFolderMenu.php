<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use Override;

/**
 * Shown when the journal command is typed in a folder that holds a link this machine did not note: Enter starts the journal
 * at that address and notes it, and Esc stops.
 */
#[TerminalKey('unknown-folder')]
#[Pregenerated('domain/Projects/resources/terminal/offline/unknown-folder.json')]
final class UnknownFolderMenu extends FolderQuestionMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'projects.menus.unknown_folder';
    }
}
