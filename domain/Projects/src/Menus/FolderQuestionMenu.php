<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A question about one folder: Enter goes on with it and Esc stops.
 */
abstract class FolderQuestionMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function sections(): array
    {
        return [
            Menu::header($this->title(), '{state.journal}'),
            Menu::text([$this->text('prompt')]),
            Menu::strong('{state.folder}'),
            Menu::note([$this->text('after')]),
            Menu::keys([MenuAction::goOn(), MenuAction::cancel()]),
        ];
    }
}
