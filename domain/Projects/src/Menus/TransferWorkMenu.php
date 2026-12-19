<?php

declare(strict_types=1);

namespace Domain\Projects\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Shown while a transfer works on the files: one step with the time since it started, which Esc stops.
 */
abstract class TransferWorkMenu extends TerminalMenu
{
    /**
     * The name of the step.
     */
    abstract protected function workName(): string;

    /**
     * What the step says it does.
     */
    abstract protected function workText(): string;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::headerWithoutLine($this->title()),
            Menu::workSince($this->workName(), $this->workText(), '{state.started}'),
            Menu::keys([MenuAction::goBack()]),
        ];
    }
}
