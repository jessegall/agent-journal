<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Attributes\TerminalKey;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The screen that sets how many agents work on a connected machine at the same time.
 */
#[TerminalKey('machine-limit')]
#[Pregenerated('domain/Terminals/resources/terminal/offline/machine-limit.json')]
final class MachineLimitMenu extends TerminalMenu
{
    #[Override]
    public function title(): string
    {
        return $this->text('limit');
    }

    #[Override]
    protected function textPrefix(): string
    {
        return 'terminals.machines.window';
    }

    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), $this->text('limit_line')),
            Menu::stateField('limit', $this->text('limit_field')),
            Menu::button('save', $this->text('save')),
            Menu::confirmKeys(),
        ];
    }
}
