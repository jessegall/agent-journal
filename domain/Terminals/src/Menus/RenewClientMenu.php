<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The question whether the journal command on this machine is updated to the version the journal runs, once or from now on.
 */
#[TerminalKey('renew-client')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/renew-client.json')]
final class RenewClientMenu extends TerminalMenu
{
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
    protected function textPrefix(): string
    {
        return 'terminals.menus.renew_client';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $later = $this->item('later')->onSelect(MenuAction::cancel());
        $update = $this->item('update')->onSelect(MenuAction::goOn());
        $always = $this->item('always')->onSelectWithKey(UpdatesMenu::ACTION, UpdatesMenu::ANSWER);

        return [
            Menu::header($this->title(), '{state.journal}'),
            Menu::lead([$this->text('prompt'), $this->text('note')]),
            Menu::list('answers', [$later, $update, $always]),
            Menu::choiceKeys(),
        ];
    }
}
