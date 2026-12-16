<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\SetValue;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Lets the user choose where the journal runs: on this machine, reached at localhost, or on a server, reached at its
 * own address.
 */
#[Pregenerated('installer/menus/install-where.json')]
final class InstallWhereMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-where';
    }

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
        return 'core.terminal_menus.offline.install_where_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $machine = $this->item('machine')->withLine($this->text('machine_line'));
        $server = $this->item('server')->withLine($this->text('server_line'));

        return [
            $this->header(),
            Menu::listWithLinesBelow('where', [
                $machine->onSelect(new SetValue('place', 'machine')),
                $server->onSelect(new SetValue('place', 'server')),
            ]),
            Menu::choiceKeys(),
        ];
    }
}
