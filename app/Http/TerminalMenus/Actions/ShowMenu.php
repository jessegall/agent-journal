<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Actions;

use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Keys\EnterKey;
use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\TerminalMenu;
use Override;
use ReflectionClass;

/**
 * Shows another screen written ahead of time, named by its class and found by the file it is written to.
 */
final readonly class ShowMenu extends MenuAction
{
    /**
     * @param  class-string<TerminalMenu>  $menu
     */
    public function __construct(private string $menu) {}

    #[Override]
    public function name(): string
    {
        return 'show_menu';
    }

    #[Override]
    public function values(): array
    {
        $pregenerated = new ReflectionClass($this->menu)->getAttributes(Pregenerated::class)[0]->newInstance();

        return [
            'menu' => $pregenerated->path,
        ];
    }

    #[Override]
    public function verb(): string
    {
        return __('core.terminal_menus.actions.choose');
    }

    #[Override]
    public function key(): MenuKey
    {
        return new EnterKey();
    }
}
