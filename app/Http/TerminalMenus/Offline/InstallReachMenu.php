<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\SetValue;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * How users reach a journal installed on a server: at the server's own address, through a proxy of the owner's in
 * front of it, or at a domain the journal serves itself on the usual web ports.
 */
#[Pregenerated('installer/menus/install-reach.json')]
final class InstallReachMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'install-reach';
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
        return 'core.terminal_menus.offline.install_reach_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $address = $this->item('address')->withLine($this->text('address_line'));
        $proxy = $this->item('proxy')->withLine($this->text('proxy_line'));
        $served = $this->item('served')->withLine($this->text('served_line'));

        return [
            $this->header(),
            Menu::listWithLinesBelow('reach', [
                $address->onSelect(new SetValue('reach', 'address')),
                $proxy->onSelect(new SetValue('reach', 'proxy')),
                $served->onSelect(new SetValue('reach', 'served')),
            ]),
            Menu::choiceKeys(),
        ];
    }
}
