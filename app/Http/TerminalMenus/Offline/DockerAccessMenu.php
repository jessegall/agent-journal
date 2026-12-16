<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\Close;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * Docker runs but refuses the user: the command that adds them to its group, and that the install line runs again after
 * a new login.
 */
#[Pregenerated('installer/menus/docker-access.json')]
final class DockerAccessMenu extends TerminalMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'docker-access';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.terminal_menus.offline.docker_access_menu.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.docker_access_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $refusal = PageNoticeData::of(Icon::Terminal, $this->text('refused'), $this->text('then'));

        return [
            Menu::header($this->title(), $this->text('line')),
            Menu::notice($refusal, MenuRole::Warning),
            Menu::lead([
                $this->text('add_user'),
                '{state.access_command}',
                '{state.access_address}',
            ]),
            Menu::keys([new Close(), new Quit()]),
        ];
    }
}
